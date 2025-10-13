# Database Integration Setup Guide

## 📋 Quick Setup Steps

### 1. **Set Up the Database in phpMyAdmin**

1. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
2. Click on "SQL" tab
3. Copy and paste the contents of `config/setup.sql`
4. Click "Go" to execute the SQL

This will create:
- Database: `chatbot_db`
- Table: `users` (for user authentication)
- Table: `chat_messages` (optional - for persistent chat storage)
- Table: `user_sessions` (optional - for advanced session management)

### 2. **Update Database Configuration**

Open `config/database.php` and update these values if needed:

```php
define('DB_HOST', 'localhost');      // Your database host
define('DB_NAME', 'chatbot_db');     // Your database name
define('DB_USER', 'root');           // Your database username
define('DB_PASS', '');               // Your database password
```

### 3. **Test the Application**

1. Start your web server (XAMPP, WAMP, or similar)
2. Navigate to `http://localhost/IS-115-Chatbot/public/`
3. You should see the **Register** page
4. Create a new account
5. After registration, you'll be automatically logged in to the chat

## 🎯 Features Implemented

### ✅ User Registration
- Username validation (3-50 characters, alphanumeric + underscore)
- Email validation
- Password hashing with bcrypt
- Duplicate prevention
- Auto-login after registration

### ✅ User Login
- Secure password verification
- Session management
- Remember user across pages

### ✅ User Logout
- Appears in sidebar footer
- Clears session data
- Redirects to login page

### ✅ Protected Chat Area
- Only accessible when logged in
- Shows username in sidebar
- Maintains chat history per session

## 📁 Project Structure

```
IS-115-Chatbot/
├── config/
│   ├── database.php        # Database connection
│   └── setup.sql          # Database schema
├── public/
│   ├── index.php          # Main entry point with routing
│   └── assets/
│       ├── css/
│       │   └── stylesheet.css  # Includes auth page styles
│       └── js/
│           └── main.js
├── src/
│   ├── controllers/
│   │   ├── AuthController.php   # Authentication logic
│   │   └── ChatController.php   # Chat logic
│   ├── models/
│   │   └── User.php            # User database operations
│   └── views/
│       ├── login.php           # Login page
│       ├── register.php        # Registration page
│       └── chat.php            # Chat interface
```

## 🔐 Security Features

- **Password Hashing**: Uses PHP's `password_hash()` with bcrypt
- **SQL Injection Prevention**: PDO prepared statements
- **XSS Protection**: All output is escaped with `htmlspecialchars()`
- **CSRF Protection**: Session-based form handling
- **Session Security**: Proper session destruction on logout

## 🛠️ Common Issues & Solutions

### Issue: "Database connection failed"
**Solution**: Check your database credentials in `config/database.php`

### Issue: "Access denied for user 'root'"
**Solution**: Make sure your MySQL server is running and credentials are correct

### Issue: "Table 'chatbot_db.users' doesn't exist"
**Solution**: Run the SQL from `config/setup.sql` in phpMyAdmin

### Issue: Page redirects in a loop
**Solution**: Clear your browser cookies and restart the session

## 🚀 Usage Flow

1. **First Visit** → Redirected to Login page
2. **Click "Register here"** → Go to Registration page
3. **Fill registration form** → Create account
4. **Auto-login** → Redirect to Chat interface
5. **Chat with bot** → Messages saved in session
6. **Click "Logout"** → Session cleared, redirect to Login

## 🔄 How Authentication Works

### Registration Flow:
1. User submits registration form
2. `AuthController::register()` validates input
3. `User::create()` hashes password and saves to database
4. Session created automatically
5. User redirected to chat

### Login Flow:
1. User submits login form
2. `AuthController::login()` finds user in database
3. Password verified using `password_verify()`
4. Session created with user data
5. User redirected to chat

### Logout Flow:
1. User clicks "Logout" link
2. `AuthController::logout()` clears session
3. Session cookie destroyed
4. User redirected to login page

## 📊 Database Schema

### Users Table
| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key, auto-increment |
| username | VARCHAR(50) | Unique username |
| email | VARCHAR(100) | Unique email address |
| password | VARCHAR(255) | Hashed password |
| created_at | TIMESTAMP | Account creation time |
| updated_at | TIMESTAMP | Last update time |

## 💡 Next Steps (Optional Enhancements)

1. **Remember Me** functionality
2. **Password reset** via email
3. **User profile** page
4. **Save chat history** to database (use `chat_messages` table)
5. **Multiple chat rooms** per user
6. **Email verification** on registration
7. **Social login** (Google, Facebook)

## 📝 Files Changed/Added

### New Files Created:
- ✅ `config/database.php` - Database connection
- ✅ `config/setup.sql` - SQL schema
- ✅ `src/models/User.php` - User model
- ✅ `src/controllers/AuthController.php` - Authentication controller
- ✅ `src/views/login.php` - Login page
- ✅ `src/views/register.php` - Registration page

### Files Modified:
- ✅ `public/index.php` - Added authentication routing
- ✅ `src/controllers/ChatController.php` - Updated bot response logic
- ✅ `src/views/chat.php` - Added logout button and username display
- ✅ `public/assets/css/stylesheet.css` - Added auth page styles and sidebar footer
- ✅ `public/assets/js/main.js` - Already optimized

---

**Your authentication system is now ready to use! 🎉**
