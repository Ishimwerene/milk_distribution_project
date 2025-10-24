#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>
#include <WiFiClient.h>
#include <Keypad.h>
#include <LiquidCrystal_I2C.h>
#include <ArduinoJson.h>

// ====== WiFi Configuration ======
const char* ssid = "YOUR_WIFI_SSID";
const char* password = "YOUR_WIFI_PASSWORD";
const char* serverURL = "http://your-server.com/milk_system/api/";

// ====== PIN Configuration ======
const int relayPin = D1;          // Relay for valve control
const int flowSensorPin = D2;     // Flow sensor pulse input
const int trigPin = D5;           // Ultrasonic sensor
const int echoPin = D6;           // Ultrasonic sensor
const int qualitySensorPin = A0;  // Milk quality sensor

// ====== Keypad Configuration ======
const byte ROWS = 4;
const byte COLS = 4;
char keys[ROWS][COLS] = {
  {'1','2','3','A'},
  {'4','5','6','B'},
  {'7','8','9','C'},
  {'*','0','#','D'}
};
byte rowPins[ROWS] = {D0, D7, D8, D9};
byte colPins[COLS] = {D10, D11, D12, D13};
Keypad keypad = Keypad(makeKeymap(keys), rowPins, colPins, ROWS, COLS);

// ====== LCD Setup ======
LiquidCrystal_I2C lcd(0x27, 16, 2);

// ====== Global Variables ======
volatile int flowPulseCount = 0;
float totalLiters = 0;
int totalML = 0;
float currentAmount = 0;
float pricePerLiter = 150.00;  // Default price
int flowCalibration = 450;     // Pulses per liter
float minMilkQuality = 3.0;    // Minimum quality standard
float maxMilkQuality = 4.5;    // Maximum quality standard
String currentInput = "";
bool transactionInProgress = false;
unsigned long lastDebounceTime = 0;

// ====== Setup ======
void setup() {
  Serial.begin(115200);
  
  // Initialize components
  lcd.begin();
  lcd.backlight();
  lcd.clear();
  lcd.print("Milk System");
  lcd.setCursor(0, 1);
  lcd.print("Initializing...");
  
  pinMode(relayPin, OUTPUT);
  pinMode(flowSensorPin, INPUT_PULLUP);
  pinMode(trigPin, OUTPUT);
  pinMode(echoPin, INPUT);
  pinMode(qualitySensorPin, INPUT);
  
  digitalWrite(relayPin, LOW);  // Valve closed initially
  
  // Attach interrupt for flow sensor
  attachInterrupt(digitalPinToInterrupt(flowSensorPin), flowPulse, RISING);
  
  // Connect to WiFi
  connectToWiFi();
  
  // Get system settings from server
  getSystemSettings();
  
  lcd.clear();
  lcd.print("Ready");
  lcd.setCursor(0, 1);
  lcd.print("Enter Amount: ");
}

// ====== Main Loop ======
void loop() {
  if (!transactionInProgress) {
    handleKeypadInput();
  } else {
    monitorFlow();
  }
  
  // Update tank level periodically
  static unsigned long lastTankUpdate = 0;
  if (millis() - lastTankUpdate > 10000) {  // Every 10 seconds
    updateTankLevel();
    lastTankUpdate = millis();
  }
}

// ====== Flow Sensor Interrupt ======
void IRAM_ATTR flowPulse() {
  if (transactionInProgress) {
    flowPulseCount++;
  }
}

// ====== Keypad Input Handler ======
void handleKeypadInput() {
  char key = keypad.getKey();
  
  if (key) {
    if (key >= '0' && key <= '9') {
      currentInput += key;
      updateDisplay();
    } else if (key == '#') {  // Enter/Start transaction
      if (currentInput.length() > 0) {
        startTransaction();
      }
    } else if (key == '*') {  // Clear input
      currentInput = "";
      updateDisplay();
    } else if (key == 'A') {  // Check tank level
      displayTankLevel();
    } else if (key == 'B') {  // Check price and settings
      displaySystemInfo();
    } else if (key == 'C') {  // Check milk quality
      checkMilkQualityOnly();
    }
  }
}

// ====== Update Display ======
void updateDisplay() {
  lcd.clear();
  lcd.print("Amount: RWF ");
  lcd.print(currentInput);
  lcd.setCursor(0, 1);
  if (currentInput.length() > 0) {
    float amount = currentInput.toFloat();
    float liters = amount / pricePerLiter;
    int ml = liters * 1000;
    lcd.print("Milk: ");
    lcd.print(ml);
    lcd.print(" ML");
  } else {
    lcd.print("Enter amount");
  }
}

// ====== Read Milk Quality ======
float readMilkQuality() {
  // Simulate milk quality reading (replace with actual sensor logic)
  // For now, we'll return a random value between 3.0 and 4.5 for testing
  // In real implementation, read from your quality sensor
  float quality = 3.0 + (random(0, 150) / 100.0); // Random between 3.0 and 4.5
  
  Serial.print("Milk Quality: ");
  Serial.println(quality, 1);
  return quality;
}

// ====== Check Milk Quality ======
bool checkMilkQuality() {
  float quality = readMilkQuality();
  
  lcd.clear();
  lcd.print("Checking Quality");
  lcd.setCursor(0, 1);
  lcd.print("Quality: ");
  lcd.print(quality, 1);
  delay(2000);
  
  if (quality >= minMilkQuality && quality <= maxMilkQuality) {
    lcd.clear();
    lcd.print("Quality: GOOD");
    lcd.setCursor(0, 1);
    lcd.print(quality, 1);
    Serial.println("Milk quality: ACCEPTED");
    delay(1000);
    return true;
  } else {
    lcd.clear();
    lcd.print("Quality: POOR");
    lcd.setCursor(0, 1);
    lcd.print(quality, 1);
    Serial.println("Milk quality: REJECTED");
    delay(3000);
    return false;
  }
}

// ====== Check Milk Quality Only (for manual check) ======
void checkMilkQualityOnly() {
  checkMilkQuality();
  resetSystem();
}

// ====== Start Transaction ======
void startTransaction() {
  currentAmount = currentInput.toFloat();
  float requiredLiters = currentAmount / pricePerLiter;
  int requiredML = requiredLiters * 1000;
  int requiredPulses = requiredLiters * flowCalibration;
  
  // Display transaction summary
  lcd.clear();
  lcd.print("RWF ");
  lcd.print(currentAmount);
  lcd.setCursor(0, 1);
  lcd.print(requiredML);
  lcd.print(" ML (");
  lcd.print(requiredLiters, 2);
  lcd.print(" L)");
  delay(2000);
  
  // Check milk quality first
  if (!checkMilkQuality()) {
    lcd.clear();
    lcd.print("Poor Milk Quality");
    lcd.setCursor(0, 1);
    lcd.print("Transaction Canceled");
    delay(3000);
    resetSystem();
    return;
  }
  
  // Check if enough milk in tank
  float currentLevel = getTankLevel();
  if (currentLevel < requiredLiters) {
    lcd.clear();
    lcd.print("Insufficient");
    lcd.setCursor(0, 1);
    lcd.print("milk in tank!");
    delay(3000);
    resetSystem();
    return;
  }
  
  lcd.clear();
  lcd.print("Starting...");
  lcd.setCursor(0, 1);
  lcd.print("0/");
  lcd.print(requiredML);
  lcd.print(" ML");
  delay(1000);
  
  // Reset flow counter and start transaction
  flowPulseCount = 0;
  totalLiters = 0;
  totalML = 0;
  transactionInProgress = true;
  
  // Open valve
  digitalWrite(relayPin, HIGH);
  delay(500);  // Allow valve to open fully
}

// ====== Monitor Flow During Transaction ======
void monitorFlow() {
  // Calculate current quantity in ML
  totalLiters = flowPulseCount / float(flowCalibration);
  totalML = totalLiters * 1000;
  float requiredLiters = currentAmount / pricePerLiter;
  int requiredML = requiredLiters * 1000;
  int requiredPulses = requiredLiters * flowCalibration;
  
  // Update display with ML progress
  lcd.clear();
  lcd.print("Dispensing...");
  lcd.setCursor(0, 1);
  lcd.print(totalML);
  lcd.print("/");
  lcd.print(requiredML);
  lcd.print(" ML");
  
  // Check if required quantity reached
  if (flowPulseCount >= requiredPulses) {
    endTransaction();
  }
}

// ====== End Transaction ======
void endTransaction() {
  // Close valve
  digitalWrite(relayPin, LOW);
  transactionInProgress = false;
  
  // Get final milk quality reading
  float finalQuality = readMilkQuality();
  
  // Send transaction to server with quality data
  sendTransactionToServer(finalQuality);
  
  // Display completion message
  lcd.clear();
  lcd.print("Completed!");
  lcd.setCursor(0, 1);
  lcd.print(totalML);
  lcd.print(" ML Dispensed");
  delay(3000);
  
  resetSystem();
}

// ====== Reset System ======
void resetSystem() {
  currentInput = "";
  currentAmount = 0;
  flowPulseCount = 0;
  totalLiters = 0;
  totalML = 0;
  transactionInProgress = false;
  
  lcd.clear();
  lcd.print("Ready");
  lcd.setCursor(0, 1);
  lcd.print("Enter Amount: ");
}

// ====== Get Tank Level ======
float getTankLevel() {
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);
  
  long duration = pulseIn(echoPin, HIGH, 30000);
  if (duration == 0) return 0;
  
  float distance = duration * 0.034 / 2;  // Distance in cm
  
  // Convert distance to liters (adjust based on tank dimensions)
  // Assuming cylindrical tank with known dimensions
  float tankHeight = 100.0;  // cm - adjust based on your tank
  float tankRadius = 50.0;   // cm - adjust based on your tank
  float milkHeight = tankHeight - distance;
  
  if (milkHeight < 0) milkHeight = 0;
  float volumeLiters = (3.14159 * tankRadius * tankRadius * milkHeight) / 1000.0;
  
  return volumeLiters;
}

// ====== Update Tank Level on Server ======
void updateTankLevel() {
  if (WiFi.status() != WL_CONNECTED) return;
  
  float currentLevel = getTankLevel();
  
  HTTPClient http;
  WiFiClient client;
  
  String url = String(serverURL) + "update_tank_level.php";
  String data = "tank_id=1&current_level=" + String(currentLevel, 2);
  
  http.begin(client, url);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  
  int httpCode = http.POST(data);
  if (httpCode == 200) {
    Serial.println("Tank level updated: " + String(currentLevel, 2) + "L");
  }
  
  http.end();
}

// ====== Send Transaction to Server ======
void sendTransactionToServer(float milkQuality) {
  if (WiFi.status() != WL_CONNECTED) return;
  
  HTTPClient http;
  WiFiClient client;
  
  String url = String(serverURL) + "record_transaction.php";
  
  StaticJsonDocument<300> jsonDoc;
  jsonDoc["user_id"] = 1;  // Default customer
  jsonDoc["tank_id"] = 1;
  jsonDoc["amount_paid"] = currentAmount;
  jsonDoc["milk_quantity"] = totalLiters;
  jsonDoc["flow_ml"] = totalML;
  jsonDoc["flow_pulses"] = flowPulseCount;
  jsonDoc["milk_quality"] = milkQuality;
  
  String jsonData;
  serializeJson(jsonDoc, jsonData);
  
  http.begin(client, url);
  http.addHeader("Content-Type", "application/json");
  
  int httpCode = http.POST(jsonData);
  if (httpCode == 200) {
    Serial.println("Transaction recorded successfully with quality data");
  } else {
    Serial.println("Error recording transaction");
  }
  
  http.end();
}

// ====== Get System Settings From Server ======
void getSystemSettings() {
  if (WiFi.status() != WL_CONNECTED) return;
  
  HTTPClient http;
  WiFiClient client;
  
  String url = String(serverURL) + "get_system_settings.php";
  
  http.begin(client, url);
  int httpCode = http.GET();
  
  if (httpCode == 200) {
    String response = http.getString();
    StaticJsonDocument<200> jsonDoc;
    deserializeJson(jsonDoc, response);
    
    pricePerLiter = jsonDoc["price_per_liter"];
    flowCalibration = jsonDoc["flow_calibration"];
    minMilkQuality = jsonDoc["min_milk_quality"];
    maxMilkQuality = jsonDoc["max_milk_quality"];
    
    Serial.println("System settings updated:");
    Serial.println("Price: " + String(pricePerLiter));
    Serial.println("Flow Cal: " + String(flowCalibration));
    Serial.println("Min Quality: " + String(minMilkQuality));
    Serial.println("Max Quality: " + String(maxMilkQuality));
  } else {
    Serial.println("Error getting system settings, using defaults");
  }
  
  http.end();
}

// ====== Display Functions ======
void displayTankLevel() {
  float level = getTankLevel();
  lcd.clear();
  lcd.print("Tank Level:");
  lcd.setCursor(0, 1);
  lcd.print(level, 1);
  lcd.print(" L (");
  lcd.print(level * 1000, 0);
  lcd.print(" ML)");
  delay(3000);
  updateDisplay();
}

void displaySystemInfo() {
  lcd.clear();
  lcd.print("Price: RWF ");
  lcd.print(pricePerLiter);
  lcd.setCursor(0, 1);
  lcd.print("Quality: ");
  lcd.print(minMilkQuality, 1);
  lcd.print("-");
  lcd.print(maxMilkQuality, 1);
  delay(3000);
  updateDisplay();
}

// ====== WiFi Connection ======
void connectToWiFi() {
  Serial.print("Connecting to WiFi...");
  WiFi.begin(ssid, password);
  
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(1000);
    Serial.print(".");
    attempts++;
    // Show progress on LCD
    lcd.setCursor(0, 1);
    lcd.print("WiFi ");
    lcd.print(attempts);
    lcd.print("/20");
  }
  
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi Connected!");
    Serial.print("IP: ");
    Serial.println(WiFi.localIP());
    lcd.clear();
    lcd.print("WiFi Connected");
    delay(1000);
  } else {
    Serial.println("\nWiFi Failed!");
    lcd.clear();
    lcd.print("WiFi Failed!");
    lcd.setCursor(0, 1);
    lcd.print("Using defaults");
    delay(2000);
  }
}