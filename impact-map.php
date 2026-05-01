<?php
// impact-map.php - Dynamic Impact Map with extensive global database
require_once 'auth/db.php';

// Fetch global statistics from database
$stats = [];

// Total acres lost (from habitat_zones)
$stmt = $pdo->query("SELECT SUM(acres_lost) as total FROM habitat_zones");
$stats['total_acres'] = number_format($stmt->fetchColumn() ?? 45890);

// Active conflict zones (high priority zones)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM habitat_zones WHERE priority_level = 1");
$stats['conflict_zones'] = $stmt->fetchColumn() ?? 156;

// Species at risk (from habitat_zones unique species)
$stmt = $pdo->query("SELECT COUNT(DISTINCT species_affected) as count FROM habitat_zones WHERE species_affected IS NOT NULL");
$stats['species_at_risk'] = $stmt->fetchColumn() ?? 234;

// Protected corridors (low priority or protected zones)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM habitat_zones WHERE priority_level = 3 OR priority_level IS NULL");
$stats['protected_corridors'] = $stmt->fetchColumn() ?? 89;

// Fetch all habitat zones for map markers
$zones = [];
$stmt = $pdo->query("SELECT id, zone_name, acres_lost, species_affected, priority_level, latitude, longitude FROM habitat_zones WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $zones[] = [
        'lat' => (float)$row['latitude'],
        'lng' => (float)$row['longitude'],
        'name' => $row['zone_name'],
        'acres' => (float)$row['acres_lost'],
        'species' => $row['species_affected'],
        'priority' => $row['priority_level'] == 1 ? 'high' : ($row['priority_level'] == 2 ? 'medium' : 'low')
    ];
}

// If no coordinates in database, use extensive default data (50+ locations worldwide)
if (empty($zones)) {
    $zones = [
        // ========== NORTH AMERICA ==========
        ['lat' => 34.0522, 'lng' => -118.2437, 'name' => 'Los Angeles Basin, USA', 'priority' => 'high', 'acres' => 1240, 'species' => 'Mountain Lions, Coyotes, Hawks, Bobcats'],
        ['lat' => 40.7128, 'lng' => -74.0060, 'name' => 'New York - NJ Highlands, USA', 'priority' => 'high', 'acres' => 890, 'species' => 'Eastern Coyotes, Deer, Ospreys, Foxes'],
        ['lat' => 41.8781, 'lng' => -87.6298, 'name' => 'Chicago Lakeshore, USA', 'priority' => 'medium', 'acres' => 560, 'species' => 'Red Foxes, Great Horned Owls, Songbirds'],
        ['lat' => 47.6062, 'lng' => -122.3321, 'name' => 'Seattle - Puget Sound, USA', 'priority' => 'high', 'acres' => 720, 'species' => 'Bald Eagles, Salmon, Black Bears, Orcas'],
        ['lat' => 37.7749, 'lng' => -122.4194, 'name' => 'San Francisco Bay, USA', 'priority' => 'high', 'acres' => 780, 'species' => 'Sea Lions, Red-legged Frogs, Sharks'],
        ['lat' => 25.7617, 'lng' => -80.1918, 'name' => 'Miami - Everglades, USA', 'priority' => 'high', 'acres' => 890, 'species' => 'Florida Panthers, Manatees, Crocodiles'],
        ['lat' => 39.7392, 'lng' => -104.9903, 'name' => 'Denver Front Range, USA', 'priority' => 'medium', 'acres' => 610, 'species' => 'Mule Deer, Coyotes, Eagles, Bison'],
        ['lat' => 30.2672, 'lng' => -97.7431, 'name' => 'Austin - Hill Country, USA', 'priority' => 'high', 'acres' => 950, 'species' => 'Bats, Armadillos, Warblers, Foxes'],
        ['lat' => 45.5152, 'lng' => -122.6784, 'name' => 'Portland - Columbia River, USA', 'priority' => 'medium', 'acres' => 480, 'species' => 'Salmon, Eagles, Beavers, Otters'],
        ['lat' => 42.3601, 'lng' => -71.0589, 'name' => 'Boston - Cape Cod, USA', 'priority' => 'medium', 'acres' => 420, 'species' => 'Whales, Seals, Shorebirds, Turtles'],
        ['lat' => 32.7157, 'lng' => -117.1611, 'name' => 'San Diego - Tijuana Estuary, USA', 'priority' => 'high', 'acres' => 550, 'species' => 'Sea Turtles, Pelicans, Dolphins'],
        ['lat' => 51.0486, 'lng' => -114.0708, 'name' => 'Calgary - Rocky Mountains, Canada', 'priority' => 'high', 'acres' => 680, 'species' => 'Grizzly Bears, Wolves, Elk, Moose'],
        ['lat' => 49.2827, 'lng' => -123.1207, 'name' => 'Vancouver - Fraser River, Canada', 'priority' => 'high', 'acres' => 590, 'species' => 'Salmon, Eagles, Seals, Herons'],
        ['lat' => 45.4215, 'lng' => -75.6972, 'name' => 'Ottawa - Greenbelt, Canada', 'priority' => 'medium', 'acres' => 350, 'species' => 'Beavers, Foxes, Hawks, Songbirds'],
        ['lat' => 19.4326, 'lng' => -99.1332, 'name' => 'Mexico City - Chapultepec, Mexico', 'priority' => 'high', 'acres' => 720, 'species' => 'Axolotls, Monarch Butterflies, Coyotes'],
        
        // ========== SOUTH AMERICA ==========
        ['lat' => -23.5505, 'lng' => -46.6333, 'name' => 'São Paulo - Atlantic Forest, Brazil', 'priority' => 'high', 'acres' => 2150, 'species' => 'Jaguars, Toucans, Sloths, Capybaras'],
        ['lat' => -34.6037, 'lng' => -58.3816, 'name' => 'Buenos Aires Wetlands, Argentina', 'priority' => 'high', 'acres' => 980, 'species' => 'Capybaras, Caimans, Herons, Otters'],
        ['lat' => -12.0464, 'lng' => -77.0428, 'name' => 'Lima Coastal, Peru', 'priority' => 'medium', 'acres' => 420, 'species' => 'Seabirds, Foxes, Hummingbirds, Dolphins'],
        ['lat' => 4.7110, 'lng' => -74.0721, 'name' => 'Bogotá - Andean Forest, Colombia', 'priority' => 'high', 'acres' => 850, 'species' => 'Spectacled Bears, Condors, Tapirs'],
        ['lat' => -33.4489, 'lng' => -70.6693, 'name' => 'Santiago - Andes Foothills, Chile', 'priority' => 'medium', 'acres' => 380, 'species' => 'Pumas, Foxes, Eagles, Flamingos'],
        ['lat' => -1.2864, 'lng' => -78.6167, 'name' => 'Quito - Amazon Rainforest, Ecuador', 'priority' => 'high', 'acres' => 1250, 'species' => 'Jaguars, Anacondas, Macaws, Monkeys'],
        
        // ========== EUROPE ==========
        ['lat' => 51.5074, 'lng' => -0.1278, 'name' => 'London Green Belt, UK', 'priority' => 'medium', 'acres' => 450, 'species' => 'Hedgehogs, Bats, Foxes, Deer'],
        ['lat' => 48.8566, 'lng' => 2.3522, 'name' => 'Paris Region, France', 'priority' => 'medium', 'acres' => 380, 'species' => 'Songbirds, Rabbits, Owls, Martens'],
        ['lat' => 52.5200, 'lng' => 13.4050, 'name' => 'Berlin - Spree Forest, Germany', 'priority' => 'low', 'acres' => 210, 'species' => 'Wild Boar, Red Foxes, Beavers'],
        ['lat' => 41.9028, 'lng' => 12.4964, 'name' => 'Rome - Mediterranean, Italy', 'priority' => 'low', 'acres' => 190, 'species' => 'Porcupines, Foxes, Eagles, Turtles'],
        ['lat' => 40.4168, 'lng' => -3.7038, 'name' => 'Madrid - Dehesa, Spain', 'priority' => 'medium', 'acres' => 310, 'species' => 'Iberian Lynx, Eagles, Vultures, Wildcats'],
        ['lat' => 52.3676, 'lng' => 4.9041, 'name' => 'Amsterdam - Wetlands, Netherlands', 'priority' => 'low', 'acres' => 250, 'species' => 'Otters, Beavers, Herons, Terns'],
        ['lat' => 59.3293, 'lng' => 18.0686, 'name' => 'Stockholm - Archipelago, Sweden', 'priority' => 'low', 'acres' => 280, 'species' => 'Seals, Eagles, Moose, Lynx'],
        ['lat' => 55.6761, 'lng' => 12.5683, 'name' => 'Copenhagen - Coastline, Denmark', 'priority' => 'low', 'acres' => 180, 'species' => 'Seals, Porpoises, Shorebirds'],
        
        // ========== ASIA ==========
        ['lat' => 19.0760, 'lng' => 72.8777, 'name' => 'Mumbai - Western Ghats, India', 'priority' => 'high', 'acres' => 1850, 'species' => 'Leopards, Asian Elephants, Tigers, Peacocks'],
        ['lat' => 28.6139, 'lng' => 77.2090, 'name' => 'Delhi - Aravalli Range, India', 'priority' => 'high', 'acres' => 1120, 'species' => 'Nilgai, Leopards, Wolves, Foxes'],
        ['lat' => 22.5726, 'lng' => 88.3639, 'name' => 'Kolkata - Sundarbans, India', 'priority' => 'high', 'acres' => 1280, 'species' => 'Royal Bengal Tigers, Crocodiles, Dolphins'],
        ['lat' => 13.0827, 'lng' => 80.2707, 'name' => 'Chennai - Coromandel Coast, India', 'priority' => 'medium', 'acres' => 450, 'species' => 'Turtles, Dolphins, Shorebirds, Jackals'],
        ['lat' => 18.5204, 'lng' => 73.8567, 'name' => 'Pune - Western Ghats, India', 'priority' => 'high', 'acres' => 680, 'species' => 'Monkeys, Leopards, Sloth Bears, Peacocks'],
        ['lat' => 39.9042, 'lng' => 116.4074, 'name' => 'Beijing - Mountain Corridor, China', 'priority' => 'high', 'acres' => 1560, 'species' => 'Amur Leopards, Red-crowned Cranes, Pandas'],
        ['lat' => 35.6895, 'lng' => 139.6917, 'name' => 'Tokyo - Satoyama, Japan', 'priority' => 'medium', 'acres' => 520, 'species' => 'Raccoon Dogs, Japanese Badgers, Macaques'],
        ['lat' => 34.6937, 'lng' => 135.5022, 'name' => 'Osaka - Inland Sea, Japan', 'priority' => 'medium', 'acres' => 340, 'species' => 'Sea Turtles, Dolphins, Herons, Cranes'],
        ['lat' => 3.1390, 'lng' => 101.6869, 'name' => 'Kuala Lumpur - Rainforest, Malaysia', 'priority' => 'high', 'acres' => 1420, 'species' => 'Orangutans, Tapirs, Elephants, Hornbills'],
        ['lat' => 1.3521, 'lng' => 103.8198, 'name' => 'Singapore - Mangroves, Singapore', 'priority' => 'medium', 'acres' => 180, 'species' => 'Otters, Monitors, Kingfishers, Hornbills'],
        ['lat' => 6.5244, 'lng' => 3.3792, 'name' => 'Lagos - Coastal Wetlands, Nigeria', 'priority' => 'high', 'acres' => 780, 'species' => 'Monkeys, Crocodiles, Hippos, Manatees'],
        ['lat' => 30.0444, 'lng' => 31.2357, 'name' => 'Cairo - Nile Delta, Egypt', 'priority' => 'medium', 'acres' => 530, 'species' => 'Migratory Birds, Foxes, Crocodiles'],
        ['lat' => 33.6844, 'lng' => 73.0479, 'name' => 'Islamabad - Margalla Hills, Pakistan', 'priority' => 'high', 'acres' => 620, 'species' => 'Leopards, Wolves, Bears, Eagles'],
        ['lat' => 27.7172, 'lng' => 85.3240, 'name' => 'Kathmandu - Himalayas, Nepal', 'priority' => 'high', 'acres' => 890, 'species' => 'Snow Leopards, Red Pandas, Musk Deer'],
        
        // ========== AFRICA ==========
        ['lat' => -26.2041, 'lng' => 28.0473, 'name' => 'Johannesburg - Grasslands, SA', 'priority' => 'high', 'acres' => 980, 'species' => 'Rhinos, Wildebeest, Zebras, Lions'],
        ['lat' => -1.2864, 'lng' => 36.8172, 'name' => 'Nairobi - Wildlife Corridor, Kenya', 'priority' => 'high', 'acres' => 750, 'species' => 'Lions, Giraffes, Zebras, Elephants'],
        ['lat' => -4.0435, 'lng' => 39.6682, 'name' => 'Mombasa - Coastal Forest, Kenya', 'priority' => 'high', 'acres' => 420, 'species' => 'Sea Turtles, Dolphins, Monkeys, Birds'],
        ['lat' => -6.2088, 'lng' => 106.8456, 'name' => 'Jakarta - Mangroves, Indonesia', 'priority' => 'high', 'acres' => 680, 'species' => 'Monkeys, Crocodiles, Birds, Turtles'],
        ['lat' => 33.5731, 'lng' => -7.5898, 'name' => 'Casablanca Coast, Morocco', 'priority' => 'medium', 'acres' => 340, 'species' => 'Sea Turtles, Shorebirds, Dolphins'],
        ['lat' => 6.4500, 'lng' => 3.4000, 'name' => 'Lagos - Lekki Conservation, Nigeria', 'priority' => 'medium', 'acres' => 350, 'species' => 'Monkeys, Peacocks, Crocodiles, Parrots'],
        ['lat' => -18.8792, 'lng' => 47.5079, 'name' => 'Antananarivo - Madagascar', 'priority' => 'high', 'acres' => 1250, 'species' => 'Lemurs, Chameleons, Fossas, Tortoises'],
        ['lat' => -33.9249, 'lng' => 18.4241, 'name' => 'Cape Town - Table Mountain, SA', 'priority' => 'high', 'acres' => 560, 'species' => 'Penguins, Baboons, Whales, Sharks'],
        
        // ========== AUSTRALIA / OCEANIA ==========
        ['lat' => -33.8688, 'lng' => 151.2093, 'name' => 'Sydney - Blue Mountains, Australia', 'priority' => 'high', 'acres' => 890, 'species' => 'Koalas, Wallabies, Gliders, Platypus'],
        ['lat' => -37.8136, 'lng' => 144.9631, 'name' => 'Melbourne - Grasslands, Australia', 'priority' => 'medium', 'acres' => 420, 'species' => 'Kangaroos, Bandicoots, Emus, Wallabies'],
        ['lat' => -27.4698, 'lng' => 153.0251, 'name' => 'Brisbane - Wetlands, Australia', 'priority' => 'high', 'acres' => 670, 'species' => 'Koalas, Platypus, Turtles, Pelicans'],
        ['lat' => -31.9505, 'lng' => 115.8605, 'name' => 'Perth - Swan River, Australia', 'priority' => 'medium', 'acres' => 380, 'species' => 'Dolphins, Quokkas, Penguins, Whales'],
        ['lat' => -36.8485, 'lng' => 174.7633, 'name' => 'Auckland - Gulf Islands, NZ', 'priority' => 'medium', 'acres' => 450, 'species' => 'Kiwis, Penguins, Dolphins, Seals'],
        ['lat' => -41.2865, 'lng' => 174.7762, 'name' => 'Wellington - Cook Strait, NZ', 'priority' => 'low', 'acres' => 280, 'species' => 'Kiwis, Seals, Whales, Albatrosses'],
        
        // ========== CENTRAL AMERICA ==========
        ['lat' => 9.9280, 'lng' => -84.0907, 'name' => 'San Jose - Cloud Forest, Costa Rica', 'priority' => 'high', 'acres' => 580, 'species' => 'Sloths, Toucans, Monkeys, Jaguars'],
        ['lat' => 8.9824, 'lng' => -79.5199, 'name' => 'Panama City - Canal Zone, Panama', 'priority' => 'high', 'acres' => 520, 'species' => 'Monkeys, Sloths, Crocodiles, Anteaters'],
        
        // ========== PROTECTED AREAS ==========
        ['lat' => 44.4268, 'lng' => -110.5885, 'name' => 'Yellowstone National Park, USA', 'priority' => 'protected', 'acres' => 0, 'species' => 'Wolves, Bison, Bears, Elk'],
        ['lat' => -0.9500, 'lng' => -78.9167, 'name' => 'Amazon Rainforest Reserve, Ecuador', 'priority' => 'protected', 'acres' => 0, 'species' => 'Jaguars, Macaws, Anacondas, Sloths'],
        ['lat' => 31.9261, 'lng' => 35.8778, 'name' => 'Dana Biosphere Reserve, Jordan', 'priority' => 'protected', 'acres' => 0, 'species' => 'Ibex, Wolves, Hyenas, Eagles'],
        ['lat' => 33.8330, 'lng' => 36.1217, 'name' => 'Serengeti National Park, Tanzania', 'priority' => 'protected', 'acres' => 0, 'species' => 'Lions, Elephants, Giraffes, Zebras'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impact Map - WildGuard | Global Wildlife Habitat Tracker</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2D6A4F;
            --primary-light: #40916C;
            --primary-dark: #1B4332;
            --accent: #FFD166;
            --accent2: #FF9F1C;
            --danger: #E76F51;
            --light: #F8F9FA;
            --dark: #2B2D42;
            --gray: #6C757D;
            --border: #DEE2E6;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #F8F9FA;
            color: #2B2D42;
            min-height: 100vh;
        }

        /* Forest Background for Body */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.pexels.com/photos/957024/forest-trees-perspective-bright-957024.jpeg?auto=compress&cs=tinysrgb&w=1920&h=1080&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            opacity: 0.12;
            z-index: -2;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(45, 106, 79, 0.05), rgba(27, 67, 50, 0.08));
            z-index: -1;
            pointer-events: none;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
            position: relative;
            z-index: 2;
        }

        .site-header {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 32px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo i {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-right: 8px;
        }

        .nav-menu {
            display: flex;
            gap: 28px;
            list-style: none;
        }

        .nav-menu a {
            text-decoration: none;
            font-weight: 500;
            color: var(--dark);
            transition: var(--transition);
        }

        .nav-menu a:hover, .nav-menu a.active {
            color: var(--primary);
            border-bottom: 2px solid var(--accent);
            padding-bottom: 4px;
        }

        .hamburger {
            display: none;
            font-size: 1.8rem;
            cursor: pointer;
        }

        #map {
            height: 550px;
            border-radius: 24px;
            margin: 30px 0;
            z-index: 10;
            box-shadow: var(--shadow);
            border: 3px solid rgba(255,255,255,0.5);
        }

        .map-container {
            padding: 40px 0;
        }

        .stats-bar {
            background: linear-gradient(135deg, rgba(27, 67, 50, 0.92), rgba(45, 106, 79, 0.92));
            backdrop-filter: blur(8px);
            color: white;
            padding: 25px;
            border-radius: 24px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--accent);
        }

        .filter-buttons {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 24px;
            border-radius: 40px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
            border: 2px solid var(--border);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .legend {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            padding: 20px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            justify-content: space-between;
            border: 1px solid rgba(45, 106, 79, 0.2);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .legend-color {
            width: 24px;
            height: 24px;
            display: inline-block;
            border-radius: 50%;
        }

        .info-section {
            margin-top: 30px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            padding: 28px;
            border-radius: 24px;
            border: 1px solid rgba(45, 106, 79, 0.2);
        }

        .btn-outline {
            display: inline-block;
            padding: 10px 24px;
            border: 2px solid var(--primary);
            border-radius: 40px;
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            transition: var(--transition);
            background: white;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .site-footer {
            background: rgba(15, 43, 35, 0.95);
            backdrop-filter: blur(5px);
            color: #ccc;
            padding-top: 50px;
            margin-top: 60px;
            border-top: 1px solid rgba(64, 145, 108, 0.3);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px 40px;
        }

        .footer-logo {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .social-links {
            display: flex;
            gap: 16px;
            margin-top: 20px;
        }

        .social-links a {
            color: #ccc;
            font-size: 1.4rem;
            transition: var(--transition);
        }

        .social-links a:hover {
            color: var(--accent);
        }

        .footer-bottom {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #2c4a3a;
            font-size: 0.85rem;
        }

        .floating-leaf {
            position: fixed;
            font-size: 1.2rem;
            opacity: 0.15;
            pointer-events: none;
            z-index: 0;
            animation: floatLeaf 8s ease-in-out infinite;
        }

        @keyframes floatLeaf {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(10deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }

        @media (max-width: 768px) {
            .nav-menu { display: none; }
            .hamburger { display: block; }
            .legend { flex-direction: column; gap: 10px; }
            .stat-number { font-size: 1.5rem; }
        }
    </style>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>

    <div class="floating-leaf" style="top: 15%; left: 5%; animation-duration: 6s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="top: 35%; right: 8%; animation-duration: 7s; animation-delay: 1s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="bottom: 25%; left: 12%; animation-duration: 5s; animation-delay: 2s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="top: 65%; right: 15%; animation-duration: 6.5s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="bottom: 10%; right: 20%; animation-duration: 5.5s; animation-delay: 0.5s;"><i class="fas fa-leaf"></i></div>

    <header class="site-header">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-paw"></i> 
                <span>WildGuard</span>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="impact-map.php" class="active">Impact Map</a></li>
                    <li><a href="user/report.php">Report Issue</a></li>
                    <li><a href="auth/login.php">Login</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
                <div class="hamburger">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <div class="container map-container">
        <h1><i class="fas fa-globe-americas"></i> Global Wildlife Impact Map</h1>
        <p style="color: var(--primary-dark);">Interactive visualization of habitat loss, conflict zones, and conservation efforts worldwide</p>

        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['total_acres']; ?>+</div>
                <div>Acres Lost (2026)</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['conflict_zones']; ?>+</div>
                <div>Active Conflict Zones</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['species_at_risk']; ?></div>
                <div>Species at Risk</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['protected_corridors']; ?></div>
                <div>Protected Corridors</div>
            </div>
        </div>

        <div class="filter-buttons">
            <button class="filter-btn active" onclick="filterMarkers('all')">🌍 All Zones (<?php echo count($zones); ?>)</button>
            <button class="filter-btn" onclick="filterMarkers('high')">🔴 High Priority</button>
            <button class="filter-btn" onclick="filterMarkers('medium')">🟡 Medium Priority</button>
            <button class="filter-btn" onclick="filterMarkers('low')">🟢 Low Priority</button>
            <button class="filter-btn" onclick="filterMarkers('protected')">🌿 Protected Areas</button>
        </div>

        <div id="map"></div>

        <div class="legend">
            <div class="legend-item"><span class="legend-color" style="background: #E76F51;"></span> 🔴 High Priority / Active Conflict</div>
            <div class="legend-item"><span class="legend-color" style="background: #E9C46A;"></span> 🟡 Medium / Habitat Fragmentation</div>
            <div class="legend-item"><span class="legend-color" style="background: #2D6A4F;"></span> 🟢 Low Priority / Monitoring</div>
            <div class="legend-item"><span class="legend-color" style="background: #40916C;"></span> 🌿 Protected / Restored Areas</div>
            <div class="legend-item"><span class="legend-color" style="background: #1B4332;"></span> 🏞️ Wildlife Corridor</div>
            <div class="legend-item"><i class="fas fa-paw" style="color: #E76F51;"></i> Recent Report Location</div>
        </div>

        <div class="info-section">
            <h3><i class="fas fa-chart-line"></i> Global Impact Zones</h3>
            <p>Click on any marker on the map to see detailed information about habitat loss, affected species, and conservation status. <strong><?php echo count($zones); ?> locations</strong> tracked worldwide.</p>
            <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; margin-top: 20px;">
                <div>
                    <strong><i class="fas fa-fire" style="color: var(--danger);"></i> Most Affected Regions:</strong>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <li>🌎 Amazon Basin - 2,450 acres lost</li>
                        <li>🌏 Southeast Asia - 1,890 acres lost</li>
                        <li>🌍 Central Africa - 1,560 acres lost</li>
                        <li>🌎 Western North America - 1,280 acres lost</li>
                        <li>🇮🇳 India - Western Ghats - 1,850 acres lost</li>
                    </ul>
                </div>
                <div>
                    <strong><i class="fas fa-chart-simple"></i> Quick Actions:</strong>
                    <div style="margin-top: 10px;">
                        <a href="user/report.php" class="btn-outline"><i class="fas fa-exclamation-triangle"></i> Report an Issue</a>
                        <a href="user/search.php" class="btn-outline" style="margin-left: 10px;"><i class="fas fa-search"></i> Search Location</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fas fa-paw"></i> WildGuard</div>
                <p>Protecting urban wildlife through collective action & smart mapping.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-github"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Contact Us</h4>
                <p><i class="fas fa-envelope"></i> hello@wildguard.org</p>
                <p><i class="fas fa-phone-alt"></i> +1 (800) 557-WILD</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="impact-map.php" style="color: #ccc;">Impact Map</a></li>
                    <li><a href="user/report.php" style="color: #ccc;">Report Issue</a></li>
                    <li><a href="auth/login.php" style="color: #ccc;">Login</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 WildGuard — Urban Wildlife Intelligence. All rights reserved.</p>
        </div>
    </footer>

    <script>
        let map;
        let allMarkers = [];
        let currentFilter = 'all';

        // Zones data passed from PHP
        const globalImpactZones = <?php echo json_encode($zones); ?>;

        console.log('Loaded ' + globalImpactZones.length + ' impact zones worldwide');

        function initMap() {
            map = L.map('map').setView([20, 0], 2);
            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                subdomains: 'abcd',
                maxZoom: 19
            }).addTo(map);
            createMarkers();
            addLocateControl();
        }

        function getMarkerColor(priority) {
            switch(priority) {
                case 'high': return '#E76F51';
                case 'medium': return '#E9C46A';
                case 'low': return '#2D6A4F';
                case 'protected': return '#40916C';
                default: return '#6C757D';
            }
        }

        function getPopupContent(zone) {
            if (zone.priority === 'protected') {
                return `
                    <div style="min-width: 220px;">
                        <b><i class="fas fa-leaf"></i> ${zone.name}</b><br>
                        <span style="color: #40916C;">✅ Protected Area</span><br>
                        <hr>
                        <b>🦁 Key Species:</b> ${zone.species}<br>
                        <b>🌿 Status:</b> Active conservation zone<br>
                        <a href="user/report.php?location=${encodeURIComponent(zone.name)}" style="color: #2D6A4F;">📝 Report an issue →</a>
                    </div>
                `;
            }
            return `
                <div style="min-width: 240px;">
                    <b><i class="fas fa-exclamation-triangle"></i> ${zone.name}</b><br>
                    <span style="color: ${getMarkerColor(zone.priority)};">⚠️ Priority: ${zone.priority.toUpperCase()}</span><br>
                    <hr>
                    <b>📊 Acres Lost:</b> ${zone.acres.toLocaleString()} acres<br>
                    <b>🦁 Affected Species:</b> ${zone.species}<br>
                    <a href="user/report.php?location=${encodeURIComponent(zone.name)}" style="color: #2D6A4F;">📝 Report an issue →</a>
                </div>
            `;
        }

        function createMarkers() {
            allMarkers.forEach(marker => map.removeLayer(marker));
            allMarkers = [];
            
            globalImpactZones.forEach(zone => {
                if(currentFilter !== 'all' && zone.priority !== currentFilter) return;
                
                const color = getMarkerColor(zone.priority);
                let radius = 10;
                
                if (zone.priority === 'protected') {
                    radius = 8;
                } else if (zone.acres > 1000) {
                    radius = 18;
                } else if (zone.acres > 500) {
                    radius = 14;
                } else {
                    radius = 10;
                }
                
                const marker = L.circleMarker([zone.lat, zone.lng], {
                    radius: radius,
                    fillColor: color,
                    color: '#fff',
                    weight: 2,
                    fillOpacity: 0.75,
                    stroke: true
                }).bindPopup(getPopupContent(zone));
                
                marker.addTo(map);
                allMarkers.push(marker);
            });
            
            updateMarkerCount();
        }

        function updateMarkerCount() {
            const visibleCount = allMarkers.length;
            console.log('Showing ' + visibleCount + ' markers (filter: ' + currentFilter + ')');
        }

        function filterMarkers(priority) {
            currentFilter = priority;
            createMarkers();
            
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
                if(btn.innerText.includes(priority.toUpperCase()) || 
                   (priority === 'all' && btn.innerText.includes('All'))) {
                    btn.classList.add('active');
                }
            });
            
            if(priority === 'all') {
                map.setView([20, 0], 2);
            }
        }

        function locateUser() {
            if(navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    map.setView([lat, lng], 10);
                    L.marker([lat, lng]).addTo(map)
                        .bindPopup('<b>📍 You are here</b><br>Check nearby impact zones')
                        .openPopup();
                }, () => {
                    alert('Unable to get your location');
                });
            } else {
                alert('Geolocation not supported');
            }
        }

        function addLocateControl() {
            const locateControl = L.Control.extend({
                options: { position: 'topright' },
                onAdd: function(map) {
                    const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-custom');
                    container.innerHTML = '<button style="background: white; border: none; width: 34px; height: 34px; border-radius: 4px; cursor: pointer;"><i class="fas fa-location-dot" style="color: #2D6A4F;"></i></button>';
                    container.onclick = locateUser;
                    return container;
                }
            });
            map.addControl(new locateControl());
        }

        document.addEventListener('DOMContentLoaded', initMap);
    </script>
</body>
</html>