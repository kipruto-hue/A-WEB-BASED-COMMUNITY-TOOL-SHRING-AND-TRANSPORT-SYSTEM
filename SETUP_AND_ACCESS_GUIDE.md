# Step-by-Step Guide to Access Your Project

## Step 1: Check XAMPP Setup
- ✅ You have XAMPP running (Apache & MySQL)
- ✅ MySQL is running

## Step 2: Verify Your Project Path
Your project is located at:
```
C:\xampp\htdocs\A WEB-BASED COMMUNITY SHARING TOOL AND TRANSPORT SYSTEM
```

## Step 3: Create the MySQL Database

1. Open phpMyAdmin:
   - Go to: `http://localhost/phpmyadmin`
   - Login (default username: `root`, password: empty)

2. Create a new database:
   - Click "New" in the left sidebar
   - Database name: `community_sharing_db`
   - Collation: `utf8mb4_unicode_ci`
   - Click "Create"

3. Import the database tables (you need to create them):
   - Click on the new database `community_sharing_db`
   - Go to "SQL" tab
   - Copy and paste the SQL below and execute

### SQL to Create Tables:

```sql
-- Users Table
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  city VARCHAR(50),
  state VARCHAR(50),
  profile_photo VARCHAR(255),
  bio TEXT,
  rating DECIMAL(3,2) DEFAULT 0,
  verification_status VARCHAR(20) DEFAULT 'unverified',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(email),
  INDEX(created_at)
);

-- Tools Table
CREATE TABLE tools (
  tool_id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  tool_name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  description TEXT,
  tool_image VARCHAR(255),
  condition_status VARCHAR(20),
  daily_rate DECIMAL(10,2),
  deposit_amount DECIMAL(10,2),
  location VARCHAR(100),
  pickup_preference VARCHAR(50),
  availability_status VARCHAR(20) DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX(owner_id),
  INDEX(category),
  INDEX(availability_status)
);

-- Tool Borrowings Table
CREATE TABLE tool_borrowings (
  borrowing_id INT AUTO_INCREMENT PRIMARY KEY,
  tool_id INT NOT NULL,
  owner_id INT NOT NULL,
  borrower_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total_cost DECIMAL(10,2),
  status VARCHAR(20) DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(tool_id) REFERENCES tools(tool_id) ON DELETE CASCADE,
  FOREIGN KEY(owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY(borrower_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX(owner_id),
  INDEX(borrower_id),
  INDEX(status)
);

-- Transport Listings Table
CREATE TABLE transport_listings (
  listing_id INT AUTO_INCREMENT PRIMARY KEY,
  driver_id INT NOT NULL,
  origin VARCHAR(100) NOT NULL,
  destination VARCHAR(100) NOT NULL,
  departure_date DATE NOT NULL,
  departure_time TIME NOT NULL,
  available_seats INT,
  price_per_seat DECIMAL(10,2),
  vehicle_type VARCHAR(50),
  vehicle_details TEXT,
  status VARCHAR(20) DEFAULT 'scheduled',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(driver_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX(driver_id),
  INDEX(departure_date)
);

-- Transport Bookings Table
CREATE TABLE transport_bookings (
  booking_id INT AUTO_INCREMENT PRIMARY KEY,
  listing_id INT NOT NULL,
  passenger_id INT NOT NULL,
  driver_id INT NOT NULL,
  seats_booked INT,
  total_price DECIMAL(10,2),
  status VARCHAR(20) DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(listing_id) REFERENCES transport_listings(listing_id) ON DELETE CASCADE,
  FOREIGN KEY(passenger_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY(driver_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX(passenger_id),
  INDEX(driver_id),
  INDEX(status)
);

-- Messages Table
CREATE TABLE messages (
  message_id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  message_text TEXT NOT NULL,
  is_read TINYINT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY(receiver_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX(receiver_id),
  INDEX(is_read)
);

-- Notifications Table
CREATE TABLE notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  notification_type VARCHAR(50),
  message TEXT,
  is_read TINYINT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX(user_id),
  INDEX(created_at)
);
```

## Step 4: Update Your Database Configuration

Edit `config/database.php` and make sure it says:

```php
$host = "localhost";
$user = "root";
$pass = "";
$db = "community_sharing_db";
```

This should already be set correctly. If not, update it.

## Step 5: Create the Uploads Folder

1. Go to your project folder:
```
C:\xampp\htdocs\A WEB-BASED COMMUNITY SHARING TOOL AND TRANSPORT SYSTEM
```

2. Create a new folder called `uploads` (for storing tool/transport images)

3. Set folder permissions (Right-click → Properties → Security)
   - Allow full control for your user account

## Step 6: Fix the 404 Error - THE MOST IMPORTANT PART

The 404 error might be because of the **folder name with spaces**. Try these URLs:

### Option A (With encoded spaces):
```
http://localhost/A%20WEB-BASED%20COMMUNITY%20SHARING%20TOOL%20AND%20TRANSPORT%20SYSTEM/
```

### Option B (Recommended - Rename folder):
Better solution: Rename the folder to have no spaces:

1. Go to: `C:\xampp\htdocs\`

2. Right-click the folder "A WEB-BASED COMMUNITY SHARING TOOL AND TRANSPORT SYSTEM"

3. Rename it to: `community-sharing-tool` (or similar without spaces)

4. Then access it at:
```
http://localhost/community-sharing-tool/
```

### Option C (Virtual Host - Advanced):
If you want to keep the folder name, create a virtual host:

1. Edit: `C:\xampp\apache\conf\extra\httpd-vhosts.conf`

2. Add at the end:
```apache
<VirtualHost *:80>
    DocumentRoot "C:\xampp\htdocs\A WEB-BASED COMMUNITY SHARING TOOL AND TRANSPORT SYSTEM"
    ServerName community-sharing.local
    <Directory "C:\xampp\htdocs\A WEB-BASED COMMUNITY SHARING TOOL AND TRANSPORT SYSTEM">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

3. Edit: `C:\Windows\System32\drivers\etc\hosts`
   Add at the end:
```
127.0.0.1 community-sharing.local
```

4. Restart Apache

5. Access at: `http://community-sharing.local/`

## Step 7: Access Your Project

After completing the above steps, go to your browser and type:

```
http://localhost/community-sharing-tool/
```

OR

```
http://localhost/community-sharing-tool/index.php
```

You should see the **Community Sharing Platform** homepage!

## Step 8: Test the Application

1. **Register a new account**
   - Click "Get Started" on homepage
   - Fill in registration form
   - Submit

2. **Login**
   - Use the credentials you just created

3. **Add a Tool**
   - Go to Dashboard or click "My Tools"
   - Click "Add Tool"
   - Fill in tool details and submit

4. **Browse Tools**
   - Go to "Tools" menu
   - Should see your added tool

5. **Test Transport**
   - Similar steps for transport listings

## Common Issues & Solutions

### Issue: Still getting 404
**Solution**: 
- Clear browser cache (Ctrl+Shift+Delete)
- Restart Apache in XAMPP
- Check folder path is correct

### Issue: "Connection failed" error
**Solution**:
- Make sure MySQL is running
- Check database name matches in `config/database.php`
- Verify database was created in phpMyAdmin

### Issue: Can't upload images
**Solution**:
- Make sure `uploads` folder exists
- Check folder has write permissions
- Try uploading a smaller image

### Issue: Links showing incorrect paths
**Solution**:
- Update `APP_URL` in `config/config.php` if needed
- Make sure all `require_once` paths are correct

## Troubleshooting

If you still get errors, check:

1. **Apache is running**: XAMPP Control Panel should show Apache running
2. **MySQL is running**: XAMPP Control Panel should show MySQL running
3. **Folder exists**: `C:\xampp\htdocs\` has your project folder
4. **Database exists**: phpMyAdmin shows `community_sharing_db`
5. **No PHP errors**: Check browser console (F12) for errors

## Next Steps After Access

Once you can access the homepage:
1. Create a test account
2. Add some sample tools
3. Add some sample transport listings
4. Test borrowing/booking features
5. Test messaging system

Good luck! 🎉
