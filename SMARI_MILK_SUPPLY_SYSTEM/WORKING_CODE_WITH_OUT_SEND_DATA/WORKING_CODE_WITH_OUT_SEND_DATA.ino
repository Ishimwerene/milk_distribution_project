#include <LiquidCrystal_I2C.h>
#include <Keypad.h>

// ----------------- PIN SETUP -----------------
const int flowSensorPin = 2;
const int relayPin = 4;
const int buzzerPin = 5;

// Ultrasonic sensor pins
const int trigPin = 12;
const int echoPin = 13;

// ----------------- GLOBAL VARIABLES -----------------
volatile long pulseCount = 0;
float currentPrice = 2.5;   // price per liter
float enteredAmount = 0.0;
float targetLiters = 0.0;
bool isDispensing = false;
unsigned long lastPulseTime = 0;
bool relayOn = false;

// Tank dimensions (for percentage calculation)
const float tankHeightCm = 30.0; // height of the tank in cm

// ----------------- LCD SETUP -----------------
LiquidCrystal_I2C lcd(0x27, 16, 2);

// ----------------- 4x3 KEYPAD -----------------
const byte ROWS = 4; 
const byte COLS = 3; 
char keys[ROWS][COLS] = {
  {'1','2','3'},
  {'4','5','6'},
  {'7','8','9'},
  {'*','0','#'}
};
byte rowPins[ROWS] = {19, 18, 17, 16}; 
byte colPins[COLS] = {15, 14, 27};     
Keypad keypad = Keypad(makeKeymap(keys), rowPins, colPins, ROWS, COLS);

const float calibrationFactor = 7.0;  // pulses per liter

// ----------------- ISR -----------------
void IRAM_ATTR pulseCounter() {
  pulseCount++;
  lastPulseTime = millis();
}

// ----------------- SETUP -----------------
void setup() {
  Serial.begin(115200);

  pinMode(relayPin, OUTPUT);
  pinMode(buzzerPin, OUTPUT);
  pinMode(flowSensorPin, INPUT_PULLUP);

  // Ultrasonic pins
  pinMode(trigPin, OUTPUT);
  pinMode(echoPin, INPUT);

  digitalWrite(relayPin, LOW); // Relay OFF initially

  lcd.begin();
  lcd.backlight();
  lcd.clear();

  attachInterrupt(digitalPinToInterrupt(flowSensorPin), pulseCounter, FALLING);

  beep(2);
  lcd.setCursor(0, 0);
  lcd.print("Milk Dispenser");
  lcd.setCursor(0, 1);
  lcd.print("Ready!");
  delay(2000);
}

// ----------------- LOOP -----------------
void loop() {
  // Display milk percentage in serial monitor
  float percentage = getMilkPercentage();
  Serial.print("Milk in tank: ");
  Serial.print(percentage, 1);
  Serial.println("%");

  if (!isDispensing) {
    enterAmount();
  } else {
    dispensingProcess();
  }

  // Safety: ensure relay is OFF if not dispensing
  if (!isDispensing && relayOn) {
    digitalWrite(relayPin, LOW);
    relayOn = false;
  }

  delay(1000); // update every second
}

// ----------------- GET MILK PERCENTAGE -----------------
float getMilkPercentage() {
  // Send ultrasonic pulse
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);

  long duration = pulseIn(echoPin, HIGH, 30000); // timeout 30ms
  float distance = duration * 0.034 / 2; // cm

  // Convert distance to percentage
  float percent = (tankHeightCm - distance) / tankHeightCm * 100.0;
  if (percent > 100) percent = 100;
  if (percent < 0) percent = 0;
  return percent;
}

// ----------------- ENTER AMOUNT -----------------
void enterAmount() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Enter Amount:RWF");

  String amountStr = "";
  char key;

  while (true) {
    key = keypad.getKey();
    if (key) {
      beep(1);
      if (key == '#') {
        enteredAmount = amountStr.toFloat();
        if (enteredAmount > 0) {
          startDispensing();
          break;
        } else {
          lcd.clear();
          lcd.print("Invalid Amount!");
          delay(2000);
          return;
        }
      } else if (key == '*') {
        amountStr = "";
        lcd.setCursor(0, 1);
        lcd.print("                ");
      } else if (key >= '0' && key <= '9') {
        amountStr += key;
        lcd.setCursor(0, 1);
        lcd.print("RWF " + amountStr);
      }
    }
    delay(20);
  }
}

// ----------------- START DISPENSING -----------------
void startDispensing() {
  pulseCount = 0;
  isDispensing = true;
  relayOn = true;
  targetLiters = enteredAmount / currentPrice;

  Serial.println("=== Dispensing Started ===");
  Serial.print("Target Liters: "); Serial.println(targetLiters, 2);

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Dispensing...");
  lcd.setCursor(0, 1);
  lcd.print("Target:");
  lcd.print(targetLiters, 2);
  lcd.print("L");

  digitalWrite(relayPin, HIGH);
  beep(2);
}

// ----------------- DISPENSING PROCESS -----------------
void dispensingProcess() {
  float currentLiters = pulseCount / calibrationFactor;
  float remainingLiters = targetLiters - currentLiters;
  if (remainingLiters < 0) remainingLiters = 0;

  lcd.setCursor(0, 0);
  lcd.print("Disp: ");
  lcd.print(currentLiters, 2);
  lcd.print("L    ");
  lcd.setCursor(0, 1);
  lcd.print("Rem: ");
  lcd.print(remainingLiters, 2);
  lcd.print("L    ");

  Serial.print("Flow: ");
  Serial.print(currentLiters, 3);
  Serial.println(" L");

  if (currentLiters >= targetLiters) {
    stopDispensing();
  }

  if (millis() - lastPulseTime > 6000UL && currentLiters > 0) {
    Serial.println("⚠️ Flow timeout — stopping");
    stopDispensing();
  }
}

// ----------------- STOP DISPENSING -----------------
void stopDispensing() {
  if (relayOn) {
    digitalWrite(relayPin, LOW); // Turn relay OFF immediately
    relayOn = false;
  }
  isDispensing = false;

  float totalLitersDispensed = pulseCount / calibrationFactor;

  lcd.clear();
  lcd.print("Done:");
  lcd.setCursor(0, 1);
  lcd.print(totalLitersDispensed, 2);
  lcd.print("L Thank you");

  Serial.println("=== Dispensing Complete ===");
  Serial.print("Total: "); Serial.print(totalLitersDispensed, 3); Serial.println(" L");

  beep(3);
  delay(3000);
}

// ----------------- BUZZER -----------------
void beep(int times) {
  for (int i = 0; i < times; i++) {
    digitalWrite(buzzerPin, HIGH);
    delay(100);
    digitalWrite(buzzerPin, LOW);
    delay(100);
  }
}
