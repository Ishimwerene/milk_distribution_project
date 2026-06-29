# Smart Milk Supply System

This project is a smart milk distribution and monitoring system designed to help manage milk sales, tank levels, pricing, and transaction records in a simple and efficient way. It combines a web-based management dashboard with Arduino-based hardware integration for real-time monitoring and dispensing control.

## Project Overview

The system is built to support a milk distribution business by providing:

- A web dashboard for administrators to monitor milk stock and sales
- Transaction recording for customer purchases
- Price management for milk per liter
- Tank level monitoring and visualization
- Hardware communication with an ESP32-based milk dispenser
- API endpoints to receive data from the embedded device

## Main Features

- Admin login and dashboard access
- Real-time overview of tank status and milk availability
- Recent transaction history and daily sales summaries
- Price setting and price history tracking
- Milk quality standards configuration
- Transaction filtering by date range
- Arduino/ESP32 integration for tank updates and dispensing events

## Tech Stack

- Frontend: PHP, HTML, Bootstrap, JavaScript
- Backend: PHP
- Database: MySQL / MariaDB
- Hardware: ESP32, flow sensor, ultrasonic sensor, relay, LCD keypad module
- Communication: HTTP API requests to the PHP backend

## Project Structure

- SMARI_MILK_SUPPLY_SYSTEM/
  - dashboard.php: main monitoring dashboard
  - index.php: login page
  - transactions.php: transaction history and filtering
  - price_management.php: price and quality configuration
  - tank_management.php: tank level monitoring and management
  - api/: PHP API endpoints for receiving data from hardware
  - config/: database and system configuration files
  - includes/: shared header and footer templates
  - DATABASE/: SQL database backup/schema
  - FINAL_COLLECT_CODE_FOR_SMART_MILK_AND_DATA_SEND_OPTION/: Arduino firmware for the device
  - smart_milk_supply_system/: additional Arduino source files

## Requirements

Before running the project, ensure you have:

- XAMPP, WAMP, or a similar local server stack
- PHP 7.4 or newer
- MySQL / MariaDB
- Arduino IDE (for firmware updates)

## Setup Instructions

1. Place the project folder in your web server root directory, such as htdocs for XAMPP.
2. Start Apache and MySQL.
3. Create a database named smart_milk_system.
4. Import the SQL file from SMARI_MILK_SUPPLY_SYSTEM/DATABASE/smart_milk_system.sql.
5. Update the database connection settings in SMARI_MILK_SUPPLY_SYSTEM/config/database.php.
6. Open the project in your browser using the local server URL.
7. Log in with the default credentials:
   - Username: admin
   - Password: 123

## Hardware Integration

The Arduino firmware in the project communicates with the PHP system to:

- Measure tank level using an ultrasonic sensor
- Send tank data to the server at regular intervals
- Record dispensing transactions after each sale
- Control the pump/relay during milk dispensing

## How the System Works

1. The administrator logs in to the dashboard.
2. The dashboard displays current tank status, recent sales, and daily activity.
3. Prices and milk quality thresholds can be updated from the management pages.
4. The hardware device sends tank and transaction information to the server through the API.
5. All information is stored in the database for review and reporting.

## Notes

- The default login credentials are intended for local development and testing.
- The system is suitable for educational, prototype, or small-scale deployment purposes.
- You may need to adjust the Arduino Wi-Fi settings and server URL to match your local network.

## Future Improvements

Possible upgrades include:

- User role management for multiple staff members
- SMS or email alerts for low tank levels
- Advanced reporting and analytics
- Improved security with password hashing and authentication enhancements
- Mobile-friendly dashboard improvements
