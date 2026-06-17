CREATE DATABASE IF NOT EXISTS ecofootprint;
USE ecofootprint;

CREATE TABLE IF NOT EXISTS carbon_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transport_emission FLOAT,
    electricity_emission FLOAT,
    food_emission FLOAT,
    waste_emission FLOAT,
    total_emission FLOAT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_name VARCHAR(255),
    carbon_saved FLOAT,
    activity_date DATE
);

CREATE TABLE IF NOT EXISTS challenges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    description TEXT,
    reward_points INT,
    status ENUM('Active','Completed') DEFAULT 'Active'
);

CREATE TABLE IF NOT EXISTS eco_tips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    category VARCHAR(100),
    description TEXT
);

-- Insert some default eco tips
INSERT INTO eco_tips (title, category, description) VALUES
('Use Reusable Bags', 'Waste', 'Bring your own reusable bags when shopping to reduce plastic waste.'),
('Unplug Electronics', 'Energy', 'Unplug electronics when not in use to prevent phantom energy draw.'),
('Walk or Bike', 'Transport', 'Walk or ride a bike for short trips instead of driving.'),
('Eat Less Meat', 'Food', 'Incorporate more plant-based meals into your diet to reduce your carbon footprint.');

-- Insert some default challenges
INSERT INTO challenges (title, description, reward_points, status) VALUES
('No Car Day', 'Avoid using a car for an entire day.', 50, 'Active'),
('Plastic-Free Week', 'Avoid single-use plastics for a whole week.', 100, 'Active'),
('Bike To Work Challenge', 'Commute to work or school using a bicycle.', 80, 'Active'),
('Energy Saving Week', 'Reduce electricity consumption by 20% this week.', 120, 'Active'),
('Recycle More Challenge', 'Recycle all eligible waste for a week.', 60, 'Active');
