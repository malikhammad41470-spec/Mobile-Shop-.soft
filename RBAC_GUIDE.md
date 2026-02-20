# Role-Based Access Control (RBAC) System
## Malik Mobile Shop Management Software

---

## 🎯 Overview

Your system now has a complete Role & Permission management system that allows you to control exactly what each user can see and do.

---

## 👥 Default Roles

### 1. **Master Admin**
- **Full System Access**
- Can manage users and assign roles
- Can access all features
- Recommended for: Shop Owner

### 2. **Admin**
- **Full Operational Access**
- Can manage products, sales, purchases, vendors
- Cannot create users or change permissions
- Recommended for: Shop Manager

### 3. **Staff**
- **Limited Access**
- Can process sales
- Can view customers
- Can handle repairs
- Cannot access inventory management or purchases
- Recommended for: Sales Staff, Front Desk

---

## 🔐 Available Permissions

1. **view_dashboard** - View main dashboard
2. **manage_products** - Add/Edit/Delete products
3. **manage_purchases** - Record purchases from vendors
4. **manage_sales** - Process sales transactions
5. **manage_repairs** - Handle repair jobs
6. **manage_vendors** - Manage supplier information
7. **manage_customers** - View and manage customers
8. **manage_users** - Create users and assign roles (Master Admin only)
9. **export_data** - Download Excel/PDF/Word reports

---

## 📋 How to Use

### For Master Admin:

1. **Login** to your account
2. Click **"Users & Roles"** in the sidebar
3. You'll see two sections:
   - **User Management**: Create new users and assign them roles
   - **Role Management**: Create custom roles and configure permissions

### Creating a New User:

1. Go to **Users & Roles**
2. Fill in:
   - Username
   - Full Name
   - Password
   - Select Role (Master Admin, Admin, or Staff)
3. Click **Create User**

### Creating a Custom Role:

1. Go to **Users & Roles** → **Manage Roles**
2. Enter:
   - Role Name (e.g., "Cashier", "Inventory Manager")
   - Description
3. Click **Create Role**
4. Click the **⚙️ Settings** icon next to the role
5. Check the permissions you want to grant
6. Click **Save Permissions**

### Changing a User's Role:

1. Go to **Users & Roles**
2. Find the user in the list
3. Select new role from dropdown
4. Click **✓** to save

---

## 🔒 Security Features

- **Automatic Permission Loading**: When a user logs in, their permissions are loaded automatically
- **Sidebar Protection**: Users only see menu items they have access to
- **Page Protection**: Even if someone tries to access a URL directly, they'll be blocked
- **Fail-Safe Mode**: If permissions aren't loaded (old session), system allows access to prevent lockouts

---

## 🚀 Quick Start Examples

### Example 1: Create a Salesperson
```
Role: Staff
Permissions: 
  ✅ View Dashboard
  ✅ Manage Sales
  ✅ Manage Customers
  ✅ Manage Repairs
```

### Example 2: Create an Inventory Manager
```
Role: Custom "Inventory Manager"
Permissions:
  ✅ View Dashboard
  ✅ Manage Products
  ✅ Manage Purchases
  ✅ Manage Vendors
  ✅ Export Data
```

### Example 3: Create a Repair Technician
```
Role: Custom "Technician"
Permissions:
  ✅ View Dashboard
  ✅ Manage Repairs
  ✅ Manage Customers
```

---

## ⚠️ Important Notes

1. **Master Admin Protection**: At least one Master Admin should always exist
2. **Current Session**: After changing permissions, users must logout and login again to see changes
3. **Backup**: Always keep a Master Admin account accessible
4. **Testing**: Test new roles with a test account before assigning to real users

---

## 🛠️ Technical Details

### Database Tables:
- `roles` - Stores role definitions
- `permissions` - Stores available permissions
- `role_permissions` - Links roles to permissions
- `users.role_id` - Links users to their assigned role

### Session Variables:
- `$_SESSION['role_name']` - Display name of role (e.g., "Master Admin")
- `$_SESSION['permissions']` - Array of permission slugs user has access to

### Functions (in config.php):
- `hasPermission($slug)` - Check if user has a specific permission
- `requirePermission($slug)` - Enforce permission or show error

---

## 📞 Support

If you need to reset the RBAC system, run:
```
http://localhost/mobile_shop_software/setup_rbac_safe.php
```

This will recreate all default roles and permissions without affecting your data.

---

**Last Updated**: February 2026
**Version**: 1.0
