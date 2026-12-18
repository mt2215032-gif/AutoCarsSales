-- AutoCarsSales — demo data
-- Usage: mysql -u root -p autocarssales < database/seed.sql
-- Demo logins:  admin@autocarssales.test / admin123
--               staff@autocarssales.test / staff123
--               jane@example.com         / customer123

INSERT INTO offices (id, name, city, country, address, phone, email) VALUES
(1, 'Manhattan Central',   'New York',  'United States',        '350 5th Ave, New York, NY 10118',        '+1 212 555 0101',  'nyc@autocarssales.test'),
(2, 'Heathrow Airport',    'London',    'United Kingdom',       'Terminal 5, Heathrow, TW6 2GA',          '+44 20 5550 0102', 'lhr@autocarssales.test'),
(3, 'Gare de Lyon',        'Paris',     'France',               '20 Bd Diderot, 75012 Paris',             '+33 1 5550 0103',  'paris@autocarssales.test'),
(4, 'Shinjuku Station',    'Tokyo',     'Japan',                '3-38-1 Shinjuku, Tokyo 160-0022',        '+81 3 5550 0104',  'tokyo@autocarssales.test'),
(5, 'Dubai Marina',        'Dubai',     'United Arab Emirates', 'Marina Walk, Dubai',                     '+971 4 555 0105',  'dubai@autocarssales.test'),
(6, 'Circular Quay',       'Sydney',    'Australia',            '1 Alfred St, Sydney NSW 2000',           '+61 2 5550 0106',  'sydney@autocarssales.test'),
(7, 'Union Station',       'Toronto',   'Canada',               '65 Front St W, Toronto, ON M5J 1E6',     '+1 416 555 0107',  'toronto@autocarssales.test'),
(8, 'Hauptbahnhof',        'Berlin',    'Germany',              'Europaplatz 1, 10557 Berlin',            '+49 30 5550 0108', 'berlin@autocarssales.test');

INSERT INTO users (id, name, email, password_hash, phone, country, license_number, role) VALUES
(1, 'Admin User',  'admin@autocarssales.test', '$2y$10$jey7PTj01r9YG6crG7MhEOp0YL/zMXeOFD0QS6sR1wogSUEfgGKLe', '+1 212 555 0000', 'United States', NULL, 'admin'),
(2, 'Desk Staff',  'staff@autocarssales.test', '$2y$10$VGZlzMg95d0t0Lct77PKE.KTUL7j7Kd5UxXWdsfXb8yBc3ZbKjd7u', '+44 20 5550 0000', 'United Kingdom', NULL, 'staff'),
(3, 'Jane Driver', 'jane@example.com',         '$2y$10$o5tZhU1RNR/9EGL38rikHOja8QgEHwh/8xIKFNNJSpwtyKujBeOTK', '+1 416 555 1234', 'Canada', 'D1234-56789-01234', 'customer');

INSERT INTO cars (id, office_id, make, model, year, category, transmission, fuel_type, seats, doors, color, mileage, plate_number, daily_rate, status, features) VALUES
(1,  1, 'Toyota',        'Corolla',      2024, 'Compact',  'Automatic', 'Hybrid',   5, 4, 'White',  12000, 'NY-4821', 45.00,  'available',  'Bluetooth, Apple CarPlay, Lane assist'),
(2,  1, 'Ford',          'Explorer',     2023, 'SUV',      'Automatic', 'Petrol',   7, 5, 'Black',  28000, 'NY-7734', 89.00,  'available',  'AWD, 3rd row, Roof rails'),
(3,  1, 'Tesla',         'Model 3',      2025, 'Electric', 'Automatic', 'Electric', 5, 4, 'Red',     4000, 'NY-EV31', 99.00,  'available',  'Autopilot, Supercharging, Glass roof'),
(4,  2, 'Volkswagen',    'Golf',         2023, 'Compact',  'Manual',    'Petrol',   5, 5, 'Blue',   19000, 'LH23 GLF', 39.00, 'available',  'Bluetooth, Parking sensors'),
(5,  2, 'BMW',           '5 Series',     2024, 'Luxury',   'Automatic', 'Diesel',   5, 4, 'Grey',   15000, 'LH24 BMW', 135.00,'available',  'Leather, Heated seats, Navigation'),
(6,  2, 'Ford',          'Transit',      2022, 'Van',      'Manual',    'Diesel',   9, 4, 'White',  54000, 'LH22 VAN', 95.00, 'available',  '9 seats, Large boot'),
(7,  3, 'Peugeot',       '208',          2024, 'Economy',  'Manual',    'Petrol',   5, 5, 'Yellow',  8000, 'FR-208-AA', 32.00,'available',  'Bluetooth, Cruise control'),
(8,  3, 'Renault',       'Zoe',          2023, 'Electric', 'Automatic', 'Electric', 5, 5, 'White',  21000, 'FR-ZOE-11', 49.00,'available',  'Fast charging, Navigation'),
(9,  3, 'Citroen',       'C5 Aircross',  2024, 'SUV',      'Automatic', 'Hybrid',   5, 5, 'Green',  11000, 'FR-C5-22', 72.00, 'available',  'Panoramic roof, Comfort seats'),
(10, 4, 'Toyota',        'Prius',        2024, 'Sedan',    'Automatic', 'Hybrid',   5, 4, 'Silver',  9000, 'TK-1101', 55.00,  'available',  'ETC card, English GPS'),
(11, 4, 'Honda',         'Fit',          2023, 'Economy',  'Automatic', 'Petrol',   5, 5, 'Blue',   17000, 'TK-2202', 35.00,  'available',  'ETC card, Compact parking'),
(12, 4, 'Nissan',        'Leaf',         2024, 'Electric', 'Automatic', 'Electric', 5, 5, 'White',   6000, 'TK-EV33', 58.00,  'maintenance','e-Pedal, CHAdeMO charging'),
(13, 5, 'Lamborghini',   'Huracan',      2023, 'Sports',   'Automatic', 'Petrol',   2, 2, 'Orange',  7000, 'DXB-777', 950.00, 'available',  'V10, Launch control, Carbon trim'),
(14, 5, 'Nissan',        'Patrol',       2024, 'SUV',      'Automatic', 'Petrol',   8, 5, 'White',  14000, 'DXB-4412', 140.00,'available',  '4x4, Desert mode, 3rd row'),
(15, 5, 'Mercedes-Benz', 'S-Class',      2025, 'Luxury',   'Automatic', 'Petrol',   5, 4, 'Black',   3000, 'DXB-1001', 320.00,'available',  'Chauffeur package, Massage seats'),
(16, 6, 'Mazda',         'CX-5',         2023, 'SUV',      'Automatic', 'Petrol',   5, 5, 'Red',    23000, 'SYD-CX5', 75.00,  'available',  'AWD, Apple CarPlay'),
(17, 6, 'Hyundai',       'i30',          2024, 'Compact',  'Manual',    'Petrol',   5, 5, 'Grey',   10000, 'SYD-I30', 42.00,  'available',  'Bluetooth, Reverse camera'),
(18, 6, 'Toyota',        'HiAce',        2022, 'Van',      'Automatic', 'Diesel',  12, 4, 'Silver', 61000, 'SYD-HIA', 120.00, 'available',  '12 seats, Roof rack'),
(19, 7, 'Honda',         'Civic',        2024, 'Sedan',    'Automatic', 'Petrol',   5, 4, 'Black',   8000, 'ON-CVC4', 52.00,  'available',  'Heated seats, Winter tyres'),
(20, 7, 'Chevrolet',     'Bolt EV',      2023, 'Electric', 'Automatic', 'Electric', 5, 5, 'Blue',   16000, 'ON-BOLT', 60.00,  'available',  'Heat pump, Fast charging'),
(21, 7, 'Jeep',          'Grand Cherokee',2024,'SUV',      'Automatic', 'Petrol',   5, 5, 'Green',  12000, 'ON-JEEP', 110.00, 'available',  '4x4, Winter package'),
(22, 8, 'Audi',          'A4',           2024, 'Sedan',    'Automatic', 'Diesel',   5, 4, 'White',  13000, 'B-AU-404', 79.00, 'available',  'Quattro, Virtual cockpit'),
(23, 8, 'Porsche',       '911 Carrera',  2024, 'Sports',   'Automatic', 'Petrol',   4, 2, 'Silver',  5000, 'B-PO-911', 420.00,'available',  'Sport Chrono, Bose audio'),
(24, 8, 'Opel',          'Corsa',        2023, 'Economy',  'Manual',    'Petrol',   5, 5, 'Red',    20000, 'B-OP-123', 29.00, 'available',  'Bluetooth, Lane assist');

INSERT INTO bookings (id, user_id, car_id, pickup_office_id, return_office_id, start_date, end_date, days, daily_rate, one_way_fee, total_amount, status, notes) VALUES
(1, 3, 19, 7, 7, '2026-11-02', '2026-11-06', 4, 52.00,  0.00,  208.00, 'completed', 'Airport pickup'),
(2, 3, 4,  2, 3, '2026-12-01', '2026-12-05', 4, 39.00, 75.00,  231.00, 'completed', 'One-way London to Paris'),
(3, 3, 3,  1, 1, '2027-01-10', '2027-01-14', 4, 99.00,  0.00,  396.00, 'confirmed', NULL);

INSERT INTO payments (booking_id, amount, method, reference, paid_at, recorded_by) VALUES
(1, 208.00, 'card', 'TXN-100001', '2026-11-02 10:15:00', 2),
(2, 231.00, 'card', 'TXN-100002', '2026-12-01 09:40:00', 2),
(3, 100.00, 'card', 'TXN-100003', '2026-12-15 18:05:00', 1);
