# SalesBets Platform - Complete Installation Guide

## 📋 Overview
SalesBets is a no-loss betting platform inspired by SalesBets.com where users can place bets on business teams hitting performance milestones without risking their stake.

## 🎯 Key Features
- ✅ No-loss betting mechanism (users never lose their stake)
- 🏆 Team profiles with performance tracking
- 📊 Leaderboards (Top Users, Top Teams, Recent Winners)
- 🔴 Live streaming integration
- 💬 Real-time chat/comments
- 💰 Deposit/Withdrawal system
- 📧 Email notifications
- 👥 Follow/Unfollow teams
- 📱 Responsive dashboard
- 🎉 Win animations and celebrations
- ⚙️ Complete admin panel

## 🛠️ Installation Steps

### 1. Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP (recommended for local development)

### 2. Setup Database

#### Option A: Using phpMyAdmin
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `salesbets`
3. Import the `database.sql` file
4. Done!

#### Option B: Using MySQL Command Line
```bash
mysql -u root -p
CREATE DATABASE salesbets;
USE salesbets;
SOURCE /path/to/salesbit/database.sql;
EXIT;
```

### 3. Configure Database Connection
Edit `config/database.php` and update these values if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'salesbets');
```

### 4. Set File Permissions
```bash
chmod 755 salesbit/
chmod 777 salesbit/uploads/
```

### 5. Access the Application

#### User Interface
- URL: `http://localhost/salesbit/`
- Register a new account or use demo account:
  - Username: `admin`
  - Password: `admin123`

#### Admin Panel
- Login as admin user
- Access: `http://localhost/salesbit/admin/dashboard.php`

## 👤 Default Accounts

### Admin Account
- **Username:** admin
- **Password:** admin123
- **Email:** admin@salesbets.com
- **Balance:** $10,000

## 📁 Project Structure

```
salesbit/
├── admin/                  # Admin panel
│   ├── dashboard.php      # Admin dashboard
│   ├── users.php          # User management
│   ├── teams.php          # Team management
│   ├── bets.php           # Bet management
│   ├── deposits.php       # Deposit approvals
│   ├── transactions.php   # Transaction history
│   ├── embeds.php         # Live stream embeds
│   ├── settings.php       # Platform settings
│   └── sidebar.php        # Admin sidebar
├── assets/
│   ├── css/
│   │   └── style.css      # Main stylesheet
│   ├── js/
│   │   └── main.js        # JavaScript functions
│   └── images/            # Images and logos
├── config/
│   ├── config.php         # Main configuration
│   └── database.php       # Database configuration
├── includes/
│   └── functions.php      # Helper functions
├── uploads/               # Uploaded files (logos, etc.)
│   └── teams/            # Team logos
├── user/                  # User dashboard
│   ├── ajax/
│   │   └── toggle-follow.php  # Follow/unfollow teams
│   ├── dashboard.php      # User dashboard
│   ├── teams.php          # Browse teams
│   ├── team-profile.php   # Team details & live stream
│   ├── leaderboards.php   # Rankings
│   ├── bet.php            # Place bets
│   ├── my-bets.php        # User's bet history
│   ├── deposit.php        # Deposit page
│   ├── withdraw.php       # Withdrawal page
│   ├── transactions.php   # Transaction history
│   ├── notifications.php  # User notifications
│   ├── profile.php        # User profile
│   └── sidebar.php        # User sidebar
├── index.php              # Landing page
├── login.php              # Login page
├── register.php           # Registration page
├── logout.php             # Logout handler
└── database.sql           # Database structure
```

## 🎮 User Features

### 1. Dashboard
- View balance and statistics
- Active bets overview
- Quick access to teams
- Live stream display
- Recent activity feed

### 2. Teams
- Browse all active teams
- Search functionality
- Follow/unfollow teams
- View team statistics
- Place bets on teams

### 3. Team Profile
- Detailed team information
- Performance metrics
- Live streaming integration
- Real-time chat/comments
- Recent bets on team
- Follower count

### 4. Betting
- **No-loss mechanism:** Users never lose their stake
- Minimum and maximum bet limits
- Reward multiplier system
- Real-time balance updates
- Bet confirmation

### 5. Leaderboards
- **Top Users:** Ranked by balance
- **Top Teams:** Ranked by performance
- **Recent Winners:** Latest winning bets
- Win rate statistics

### 6. Transactions
- Complete transaction history
- Filter by type (deposits, withdrawals, bets)
- Status tracking
- Reference numbers

### 7. Notifications
- In-app notifications
- Email notifications (configurable)
- Unread count badge
- Mark as read functionality

### 8. Profile Management
- Update email address
- Change password
- View account statistics
- Member since date

## ⚙️ Admin Features

### 1. Dashboard
- Total users count
- Total teams count
- Total bets placed
- Revenue tracking
- Recent activities

### 2. User Management
- View all users
- Search users
- Adjust user balances
- Ban/unban users
- View user statistics

### 3. Team Management
- Add/edit/remove teams
- Upload team logos
- Set crypto values
- Update performance scores
- Activate/deactivate teams

### 4. Bet Management
- View all bets
- Process bet results (win/loss)
- Refund bets
- Update bet status

### 5. Deposit Management
- Approve/reject deposits
- View pending deposits
- Manual balance adjustments

### 6. Settings
- Betting limits (min/max)
- Daily bet limits
- Reward multipliers
- Site configuration
- Maintenance mode

### 7. Embed Management
- Add live stream embeds
- YouTube/Twitch integration
- Activate/deactivate streams
- Multiple stream support

## 🔧 Configuration

### Betting Settings
Edit in Admin Panel → Settings or directly in database:
- `min_bet_amount`: Minimum bet (default: $10)
- `max_bet_amount`: Maximum bet (default: $1000)
- `daily_bet_limit`: Daily limit per user (default: $5000)
- `default_reward_multiplier`: Win multiplier (default: 1.5x)

### Email Notifications
Update in `config/config.php`:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
```

### Live Streaming
1. Go to Admin Panel → Embeds
2. Add YouTube/Twitch embed code
3. Example YouTube embed:
```html
<iframe width="100%" height="100%" 
  src="https://www.youtube.com/embed/YOUR_VIDEO_ID" 
  frameborder="0" allowfullscreen>
</iframe>
```

## 🎨 Customization

### Colors & Branding
Edit `assets/css/style.css`:
```css
:root {
    --primary-color: #6366f1;
    --secondary-color: #ec4899;
    --success-color: #10b981;
    --danger-color: #ef4444;
}
```

### Logo
Replace `assets/images/logo.png` with your logo

### Site Name
Update in `config/config.php`:
```php
define('SITE_NAME', 'Your Site Name');
```

## 🔐 Security Features
- Password hashing (bcrypt)
- SQL injection prevention (prepared statements)
- XSS protection (input sanitization)
- CSRF protection (session tokens)
- Secure session management
- Input validation

## 📊 Database Tables

### Main Tables
1. **users** - User accounts
2. **teams** - Business teams
3. **bets** - User bets/predictions
4. **transactions** - Financial transactions
5. **settings** - Platform configuration
6. **embeds** - Live stream embeds
7. **notifications** - User notifications
8. **team_followers** - Team following relationships
9. **deposit_methods** - Available payment methods

## 🚀 Post-Installation

### 1. Create Test Users
Register multiple test accounts to test features

### 2. Add Teams
- Go to Admin Panel → Teams
- Add business teams with logos
- Set performance scores

### 3. Configure Deposit Methods
- Admin Panel → Deposit Methods
- Add payment integration details
- Set min/max limits

### 4. Test Betting Flow
1. Login as user
2. Browse teams
3. Place a bet
4. Admin: Process bet result
5. Check if rewards are credited

### 5. Setup Live Streaming
- Get YouTube/Twitch embed code
- Add to Admin Panel → Embeds
- Test on team profile pages

## 🐛 Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify database credentials in `config/database.php`
- Ensure database exists

### Upload Directory Issues
```bash
chmod 777 uploads/
chmod 777 uploads/teams/
```

### Session Issues
Check PHP session configuration:
```php
session.save_path = "/tmp"
```

### Blank Page / 500 Error
Enable error reporting in `config/config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📧 Support
For issues or questions:
- Check the code comments
- Review the database structure
- Verify file permissions

## 🎯 Future Enhancements
- WebSocket integration for real-time updates
- Mobile app
- Advanced analytics
- Cryptocurrency payments
- Two-factor authentication
- Social media integration
- API for third-party integrations

## 📝 License
This project is for educational purposes.

## 🌟 Credits
Inspired by SalesBets.com concept
Built with PHP, MySQL, HTML, CSS, and JavaScript

---

**Happy Betting! 🎉**
