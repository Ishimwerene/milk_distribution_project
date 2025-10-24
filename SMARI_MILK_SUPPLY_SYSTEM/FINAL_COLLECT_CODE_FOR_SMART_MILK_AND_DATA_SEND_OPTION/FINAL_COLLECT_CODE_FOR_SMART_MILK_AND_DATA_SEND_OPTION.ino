/* Smart Milk Dispenser (ESP32)
   - LCD + Keypad UI
   - Flow sensor on GPIO2 (interrupt)
   - Relay on GPIO4
   - Buzzer on GPIO5
   - Ultrasonic HC-SR04 TRIG=D12, ECHO=D13
   - Periodic tank-level update to server every 10s
   - Transaction JSON POST at end of dispensing
   - Uses ArduinoJson + HTTPClient
*/

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <LiquidCrystal_I2C.h>
#include <Keypad.h>

// ====== WiFi / Server ======
const char* ssid = "REDEEMER";
const char* password = "Milk12345";
const char* SERVER_BASE_URL = "http://192.168.31.148/SMARI_MILK_SUPPLY_SYSTEM/api/";

// ====== PINS ======
const int flowSensorPin = 2;
const int relayPin = 4;
const int buzzerPin = 5;
const int trigPin = 12;
const int echoPin = 13;

// ====== TANK CONFIG ======
const float tankHeightCm = 30.0;          // empty tank distance
const float TOTAL_TANK_VOLUME_L = 100.0;  // full tank liters

// ====== GLOBALS ======
volatile unsigned long pulseCount = 0;
unsigned long lastPulseTime = 0;
float currentPrice = 2.5;   // price per liter
float enteredAmount = 0.0;
float targetLiters = 0.0;
bool isDispensing = false;
bool relayOn = false;

// Tank update timers
unsigned long lastTankUpdateMs = 0;
const unsigned long TANK_UPDATE_INTERVAL_MS = 10000UL; // 10s
unsigned long lastTankSerialMs = 0;
const unsigned long TANK_SERIAL_INTERVAL_MS = 1000UL;  // 1s

// Calibration
const float calibrationFactor = 7.0; // pulses per liter

// ====== LCD & KEYPAD ======
LiquidCrystal_I2C lcd(0x27, 16, 2);

const byte ROWS = 4, COLS = 3;
char keys[ROWS][COLS] = {
  {'1','2','3'},
  {'4','5','6'},
  {'7','8','9'},
  {'*','0','#'}
};
byte rowPins[ROWS] = {19, 18, 17, 16};
byte colPins[COLS] = {15, 14, 27};
Keypad keypad = Keypad(makeKeymap(keys), rowPins, colPins, ROWS, COLS);

// ====== FUNCTION DECLARATIONS ======
void IRAM_ATTR flowPulseISR();
void beep(int times);
float getMilkPercentage();
float getTankLitersFromPercent(float percent);
void connectToWiFi();
void updateTankLevelToServer(float liters, float percent);
float readMilkQuality();
void sendTransactionToServer(float litersDispensed, unsigned long pulses, float quality);
void handleKeyPress(char key);
void startDispensing();
void dispensingProcessContinuous();
void stopDispensing();

// ====== SETUP ======
void setup() {
  Serial.begin(115200);
  delay(50);

  pinMode(relayPin, OUTPUT);
  pinMode(buzzerPin, OUTPUT);
  pinMode(flowSensorPin, INPUT_PULLUP);
  pinMode(trigPin, OUTPUT);
  pinMode(echoPin, INPUT);

  digitalWrite(relayPin, LOW); // ensure OFF

  lcd.begin();
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0,0);
  lcd.print("Milk Dispenser");
  lcd.setCursor(0,1);
  lcd.print("Starting...");
  beep(2);

  attachInterrupt(digitalPinToInterrupt(flowSensorPin), flowPulseISR, FALLING);

  connectToWiFi();

  lcd.clear();
  lcd.print("Ready");
  lcd.setCursor(0,1);
  lcd.print("Enter Amount: ");
}

// ====== LOOP ======
void loop() {
  unsigned long now = millis();

  // 1️⃣ Periodic Tank Measurement (Serial Print)
  if (now - lastTankSerialMs >= TANK_SERIAL_INTERVAL_MS) {
    lastTankSerialMs = now;
    float percent = getMilkPercentage();
    float liters = getTankLitersFromPercent(percent);
    Serial.printf("Tank Level %%: %.1f | Liters: %.2f\n", percent, liters);
  }

  // 2️⃣ Periodic Tank Update to Server
  if (now - lastTankUpdateMs >= TANK_UPDATE_INTERVAL_MS) {
    lastTankUpdateMs = now;
    float percent = getMilkPercentage();
    float liters = getTankLitersFromPercent(percent);
    updateTankLevelToServer(liters, percent);
  }

  // 3️⃣ Keypad Input
  if (!isDispensing) {
    char key = keypad.getKey();
    if (key) handleKeyPress(key);
  }

  // 4️⃣ Dispensing process
  if (isDispensing) dispensingProcessContinuous();

  // 5️⃣ Ensure relay is OFF when not dispensing
  if (!isDispensing && relayOn) {
    digitalWrite(relayPin, LOW);
    relayOn = false;
  }

  delay(10); // Small delay to reduce CPU load
}

// ====== FLOW ISR ======
void IRAM_ATTR flowPulseISR() {
  pulseCount++;
  lastPulseTime = millis();
}

// ====== ULTRASONIC ======
float getMilkPercentage() {
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);

  long duration = pulseIn(echoPin, HIGH, 30000); // 30ms timeout
  if (duration == 0) return 0.0;
  float distanceCm = duration * 0.034 / 2.0;
  float percent = (tankHeightCm - distanceCm) / tankHeightCm * 100.0;
  return constrain(percent, 0.0, 100.0);
}

float getTankLitersFromPercent(float percent) {
  return (percent / 100.0) * TOTAL_TANK_VOLUME_L;
}

// ====== KEYPAD & UI ======
void handleKeyPress(char key) {
  static String amountStr = "";
  beep(1);

  if (key == '#') {
    enteredAmount = amountStr.toFloat();
    if (enteredAmount > 0) startDispensing();
    else {
      lcd.clear();
      lcd.print("Invalid Amount!");
      delay(500);
      lcd.clear();
      lcd.print("Enter Amount: ");
      amountStr = "";
    }
  } else if (key == '*') {
    amountStr = "";
    lcd.setCursor(0,1);
    lcd.print("                ");
  } else if (key >= '0' && key <= '9') {
    amountStr += key;
    lcd.setCursor(0,1);
    lcd.print("RWF " + amountStr);
  }
}

// ====== DISPENSING ======
void startDispensing() {
  pulseCount = 0;
  isDispensing = true;
  relayOn = true;
  targetLiters = enteredAmount / currentPrice;

  lcd.clear();
  lcd.setCursor(0,0);
  lcd.print("Dispensing...");
  lcd.setCursor(0,1);
  lcd.print("Target: ");
  lcd.print(targetLiters, 2);
  lcd.print(" L");

  digitalWrite(relayPin, HIGH);
  beep(2);
  Serial.println("=== Dispensing Started ===");
}

void dispensingProcessContinuous() {
  float currentLiters = pulseCount / calibrationFactor;
  float remaining = max(0.0f, targetLiters - currentLiters);

  lcd.setCursor(0,0);
  lcd.print("Out: ");
  lcd.print(currentLiters,2);
  lcd.print("L    ");

  lcd.setCursor(0,1);
  lcd.print("Rem: ");
  lcd.print(remaining,2);
  lcd.print("L    ");

  // Stop condition
  if (currentLiters >= targetLiters || (millis() - lastPulseTime > 5000UL && currentLiters > 0)) {
    float quality = readMilkQuality();
    unsigned long pulses = pulseCount;
    float litersDispensed = currentLiters;
    stopDispensing();
    sendTransactionToServer(litersDispensed, pulses, quality);
  }
}

void stopDispensing() {
  digitalWrite(relayPin, LOW);
  relayOn = false;
  isDispensing = false;

  float total = pulseCount / calibrationFactor;
  lcd.clear();
  lcd.print("Done:");
  lcd.setCursor(0,1);
  lcd.print(total,2);
  lcd.print("L Thank you");

  Serial.printf("Final dispensed liters: %.2f\n", total);
  beep(3);
  delay(500);
}

// ====== MILK QUALITY SIMULATION ======
float readMilkQuality() {
  float q = 3.0 + (random(0,150)/100.0); // 3.00 - 4.50
  Serial.printf("Milk quality (sim): %.2f\n", q);
  return q;
}

// ====== WIFI & SERVER ======
void connectToWiFi() {
  Serial.print("Connecting to WiFi...");
  WiFi.begin(ssid, password);
  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < 10000UL) {
    delay(250);
    Serial.print(".");
  }
  if (WiFi.status() == WL_CONNECTED)
    Serial.println("\nWiFi connected. IP: " + WiFi.localIP().toString());
  else
    Serial.println("\nWiFi connect failed (offline mode).");
}

void updateTankLevelToServer(float liters, float percent) {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  String url = String(SERVER_BASE_URL) + "update_tank_level.php";
  http.begin(url);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  String postData = "tank_id=1&current_level_liters=" + String(liters,2) + "&current_level_percent=" + String(percent,1);
  int httpCode = http.POST(postData);
  if (httpCode == 200)
    Serial.println("Tank level uploaded: " + String(liters,2) + " L (" + String(percent,1) + "%)");
  else
    Serial.println("Tank upload failed, code: " + String(httpCode));
  http.end();
}

void sendTransactionToServer(float litersDispensed, unsigned long pulses, float quality) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("Offline: transaction not sent");
    return;
  }

  HTTPClient http;
  WiFiClient client;
  String url = String(SERVER_BASE_URL) + "record_transaction.php";
  http.begin(client, url);
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<256> doc;
  doc["user_id"] = 1;
  doc["tank_id"] = 1;
  doc["amount_paid"] = enteredAmount;
  doc["milk_quantity_l"] = litersDispensed;
  doc["flow_pulses"] = pulses;
  doc["milk_quality"] = quality;

  String payload;
  serializeJson(doc, payload);

  int httpCode = http.POST(payload);
  if (httpCode == 200)
    Serial.println("Transaction sent OK");
  else
    Serial.println("Transaction POST failed, code: " + String(httpCode));
  http.end();
}

// ====== BEEP ======
void beep(int times) {
  for(int i=0;i<times;i++){
    digitalWrite(buzzerPin,HIGH);
    delay(120);
    digitalWrite(buzzerPin,LOW);
    delay(120);
  }
}
