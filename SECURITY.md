
# 🛡️ Security Measures in Blog Application

This document outlines the security features and best practices implemented in the blog application to ensure **data integrity**, **protection against common attacks**, and **role-based access control**.

---

## 🔑 1. Authentication & Sessions
- **Secure Login/Registration**
  - Passwords are **hashed using PHP’s `password_hash()`** before being stored in the database.
  - Verification uses `password_verify()` to ensure security.
- **Session Management**
  - User sessions are initialized only after successful login.
  - Sessions store only essential identifiers (`user_id`, `username`, `role`).
  - Sensitive actions (e.g., post creation, deletion, role updates) require a valid session.
  - `session_regenerate_id(true)` can be used at login to prevent session fixation attacks.

---

## 🧩 2. Role-Based Access Control (RBAC)
- **Users** → Can create, edit, and delete **their own posts**.
- **Editors** → Can create posts and **edit/delete all posts**.
- **Admins** → Have full privileges:
  - Manage users (update roles, reset passwords, delete users).
  - View system statistics.
  - Access the activity log (tracks post creation, editing, and deletions).

This ensures **least privilege principle**: users only have access to what they need.

---

## 🛡️ 3. Protection Against SQL Injection
- All database operations use **Prepared Statements (`$stmt->prepare`)** with bound parameters.
- No user input is directly concatenated into SQL queries.
- This prevents attackers from injecting malicious SQL code.

Example:
```php
$stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
```

---

## 🔍 4. Input Validation & Sanitization
- **Server-side validation** ensures all inputs are checked before database operations.
  - Example: usernames must be 3–50 characters.
  - Passwords must have uppercase, lowercase, number, and minimum length of 8.
- **Client-side validation** improves UX but server-side is the final gatekeeper.
- `htmlspecialchars()` is applied when displaying data to prevent **Cross-Site Scripting (XSS)**.

---

## 🔒 5. CSRF (Cross-Site Request Forgery) Protection
- Each form submission includes a **CSRF token** generated via `csrf.php`.
- Tokens are validated on the server before processing the request.
- Prevents unauthorized form submissions from external sites.

---

## 📜 6. Activity Logging
- An `activity_log` table records important actions:
  - Post creation, edits, and deletions.
  - Admin actions (role updates, user deletions, password resets).
- Each log entry includes:
  - User ID
  - Action performed
  - Timestamp
- This ensures **accountability and auditability**.

---

## 🔐 7. Password Security
- **No plain-text storage** of passwords.
- Uses PHP’s built-in hashing algorithms (`bcrypt` by default).
- Admin can reset passwords, but cannot retrieve the original password.

---

## 🌐 8. General Best Practices
- **Logout feature** clears the session securely.
- Restricted access:
  - Admin-only pages (`admin_dashboard.php`) validate `$_SESSION['role'] === 'admin'`.
  - Editors and users redirected if accessing unauthorized pages.
- Database user should have **limited privileges** (no DROP/ALTER beyond what’s required).

---

## ✅ Outcome
With these measures, the blog app is protected against:
- **SQL Injection**
- **XSS (Cross-Site Scripting)**
- **CSRF (Cross-Site Request Forgery)**
- **Session Hijacking (via regeneration & validation)**
- **Privilege Escalation (via role-based access control)**
