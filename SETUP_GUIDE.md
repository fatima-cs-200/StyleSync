# StyleSync — PHP Backend Setup Guide

## ── PROJECT STRUCTURE ──────────────────────────────────────

```
stylesync-backend/
├── .htaccess                 ← Apache URL rewriting + security
├── database.sql              ← Full DB schema + sample data
│
├── config/
│   ├── database.php          ← PDO connection (Singleton)
│   └── response.php          ← JSON helpers, CORS, sanitize
│
├── utils/
│   ├── jwt.php               ← JWT token generation/verification
│   └── validator.php         ← Input validation class
│
└── api/
    ├── auth.php              ← Register, Login, Profile
    ├── products.php          ← Full CRUD + AI Recommendations
    ├── cart.php              ← Cart management
    ├── orders.php            ← Order placement + history
    └── wishlist.php          ← Wishlist management
```

---

## ── STEP 1: REQUIREMENTS ───────────────────────────────────

Make sure you have installed:

| Software | Version | Download |
|----------|---------|----------|
| XAMPP    | 8.x     | https://www.apachefriends.org |
| PHP      | 8.0+    | Included in XAMPP |
| MySQL    | 8.0+    | Included in XAMPP |
| Apache   | 2.4+    | Included in XAMPP |

---

## ── STEP 2: INSTALL XAMPP ──────────────────────────────────

1. Download XAMPP from https://www.apachefriends.org
2. Install it (default path: `C:\xampp` on Windows)
3. Open **XAMPP Control Panel**
4. Click **Start** next to **Apache**
5. Click **Start** next to **MySQL**
6. Both should show green "Running" status

---

## ── STEP 3: COPY PROJECT FILES ─────────────────────────────

**On Windows:**
```
Copy the stylesync-backend folder to:
C:\xampp\htdocs\stylesync-backend\
```

**On Mac:**
```
Copy the stylesync-backend folder to:
/Applications/XAMPP/htdocs/stylesync-backend/
```

**On Linux:**
```
Copy the stylesync-backend folder to:
/opt/lampp/htdocs/stylesync-backend/
```

---

## ── STEP 4: SET UP DATABASE ────────────────────────────────

### Option A — Using phpMyAdmin (Recommended for beginners)

1. Open browser → go to: http://localhost/phpmyadmin
2. Click **"New"** in the left sidebar
3. Type database name: `StyleSync` → Click **Create**
4. Click on `StyleSync` database in sidebar
5. Click **"Import"** tab at the top
6. Click **"Choose File"** → select `database.sql`
7. Click **"Go"** at the bottom
8. ✅ You should see "Import has been successfully finished"

### Option B — Using MySQL Command Line

```bash
# Open terminal / command prompt
mysql -u root -p

# Inside MySQL shell:
source C:/xampp/htdocs/stylesync-backend/database.sql;
# or on Mac/Linux:
source /Applications/XAMPP/htdocs/stylesync-backend/database.sql;

exit;
```

---

## ── STEP 5: CONFIGURE DATABASE CONNECTION ──────────────────

Open the file: `config/database.php`

Edit these lines:
```php
define('DB_HOST', 'localhost');   // Usually 'localhost'
define('DB_NAME', 'StyleSync');   // Your database name
define('DB_USER', 'root');        // Your MySQL username (default: root)
define('DB_PASS', '');            // Your MySQL password (default: empty in XAMPP)
```

**Important:** Change the JWT secret before going live:
```php
define('JWT_SECRET', 'your_very_long_random_secret_key_here');
```

---

## ── STEP 6: TEST YOUR API ──────────────────────────────────

Open browser and visit:
```
http://localhost/stylesync-backend/api/products.php
```

You should see a JSON response with all products. ✅

---

## ── STEP 7: ENABLE mod_rewrite (Apache) ────────────────────

1. Open XAMPP Control Panel
2. Click **Config** next to Apache → **httpd.conf**
3. Find this line:
   ```
   #LoadModule rewrite_module modules/mod_rewrite.so
   ```
4. Remove the `#` to uncomment it:
   ```
   LoadModule rewrite_module modules/mod_rewrite.so
   ```
5. Also find `AllowOverride None` and change to `AllowOverride All`
6. **Save** the file
7. **Restart Apache** in XAMPP Control Panel

---

## ── API ENDPOINTS REFERENCE ────────────────────────────────

### Base URL
```
http://localhost/stylesync-backend/api/
```

---

### AUTH ENDPOINTS

#### Register
```http
POST /api/auth.php?action=register
Content-Type: application/json

{
  "name": "Ahmed Khan",
  "email": "ahmed@example.com",
  "password": "mypassword123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Account created successfully.",
  "data": {
    "token": "eyJhbGciOiJIUzI1NiJ9...",
    "user": { "id": 1, "name": "Ahmed Khan", "email": "ahmed@example.com" }
  }
}
```

---

#### Login
```http
POST /api/auth.php?action=login
Content-Type: application/json

{
  "email": "ahmed@example.com",
  "password": "mypassword123"
}
```

---

#### Get Profile (Protected)
```http
GET /api/auth.php?action=profile
Authorization: Bearer YOUR_TOKEN_HERE
```

---

### PRODUCTS ENDPOINTS

#### Get All Products
```http
GET /api/products.php
```

#### Filter Products
```http
GET /api/products.php?color=black
GET /api/products.php?occasion=formal
GET /api/products.php?type=shoes
GET /api/products.php?search=dress
GET /api/products.php?color=red&occasion=party&sort=price_asc
GET /api/products.php?page=1&limit=12
```

#### Get Single Product
```http
GET /api/products.php?id=1
```

#### AI Recommendations
```http
GET /api/products.php?action=recommend&id=1
```

#### Create Product (Requires Token)
```http
POST /api/products.php
Authorization: Bearer YOUR_TOKEN_HERE
Content-Type: application/json

{
  "name": "Gold Evening Gown",
  "description": "Stunning floor-length gown",
  "price": 299.99,
  "image": "https://example.com/image.jpg",
  "type": "clothing",
  "color": "gold",
  "occasions": "formal,party",
  "style": "elegant",
  "badge": "New",
  "popularity": 90
}
```

---

### CART ENDPOINTS (All require token)

#### Get Cart
```http
GET /api/cart.php
Authorization: Bearer YOUR_TOKEN
```

#### Add to Cart
```http
POST /api/cart.php
Authorization: Bearer YOUR_TOKEN
Content-Type: application/json

{
  "product_id": 3,
  "quantity": 1
}
```

#### Update Quantity
```http
PUT /api/cart.php?id=CART_ROW_ID
Authorization: Bearer YOUR_TOKEN
Content-Type: application/json

{ "quantity": 2 }
```

#### Remove from Cart
```http
DELETE /api/cart.php?id=CART_ROW_ID
Authorization: Bearer YOUR_TOKEN
```

#### Clear Cart
```http
DELETE /api/cart.php?action=clear
Authorization: Bearer YOUR_TOKEN
```

---

### ORDERS ENDPOINTS (All require token)

#### Place Order
```http
POST /api/orders.php
Authorization: Bearer YOUR_TOKEN
Content-Type: application/json

{
  "shipping_address": "123 Main Street, Lahore, Punjab",
  "payment_method": "card"
}
```

#### Get My Orders
```http
GET /api/orders.php
Authorization: Bearer YOUR_TOKEN
```

#### Get Single Order
```http
GET /api/orders.php?id=1
Authorization: Bearer YOUR_TOKEN
```

---

### WISHLIST ENDPOINTS (All require token)

#### Get Wishlist
```http
GET /api/wishlist.php
Authorization: Bearer YOUR_TOKEN
```

#### Add to Wishlist
```http
POST /api/wishlist.php
Authorization: Bearer YOUR_TOKEN

{ "product_id": 5 }
```

#### Remove from Wishlist
```http
DELETE /api/wishlist.php?id=PRODUCT_ID
Authorization: Bearer YOUR_TOKEN
```

---

## ── CONNECTING FRONTEND TO BACKEND ─────────────────────────

Add this JavaScript to your frontend HTML file:

```javascript
const API_BASE = 'http://localhost/stylesync-backend/api';
let authToken = localStorage.getItem('stylesync_token');

// Login
async function login(email, password) {
  const res = await fetch(`${API_BASE}/auth.php?action=login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password })
  });
  const data = await res.json();
  if (data.success) {
    authToken = data.data.token;
    localStorage.setItem('stylesync_token', authToken);
  }
  return data;
}

// Get products with filters
async function getProducts(filters = {}) {
  const params = new URLSearchParams(filters);
  const res = await fetch(`${API_BASE}/products.php?${params}`);
  return await res.json();
}

// Add to cart (requires login)
async function addToCart(productId, quantity = 1) {
  const res = await fetch(`${API_BASE}/cart.php`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${authToken}`
    },
    body: JSON.stringify({ product_id: productId, quantity })
  });
  return await res.json();
}

// Checkout
async function checkout(shippingAddress) {
  const res = await fetch(`${API_BASE}/orders.php`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${authToken}`
    },
    body: JSON.stringify({ shipping_address: shippingAddress })
  });
  return await res.json();
}
```

---

## ── COMMON ERRORS & FIXES ───────────────────────────────────

| Error | Cause | Fix |
|-------|-------|-----|
| `Connection failed` | Wrong DB credentials | Check `config/database.php` |
| `404 Not Found` | Wrong file path | Confirm folder is in htdocs |
| `403 Forbidden` | .htaccess blocking | Check AllowOverride All |
| `401 Unauthorized` | No/expired token | Login again, get fresh token |
| `CORS error` | Frontend on different port | Already handled in response.php |
| `500 Internal Error` | PHP syntax error | Check Apache error log |

---

## ── PRODUCTION CHECKLIST ────────────────────────────────────

Before going live:

- [ ] Change `DB_PASS` to a strong password
- [ ] Change `JWT_SECRET` to a random 64-character string
- [ ] Set `display_errors = Off` in php.ini
- [ ] Change `Access-Control-Allow-Origin: *` to your actual domain
- [ ] Use HTTPS (SSL certificate)
- [ ] Change MySQL `root` user to a restricted user
- [ ] Remove the sample data seed from database.sql

---

## ── TESTING WITH POSTMAN ────────────────────────────────────

1. Download Postman: https://www.postman.com/downloads
2. Create a new Collection: "StyleSync API"
3. Set base URL variable: `http://localhost/stylesync-backend/api`
4. Test register → copy token → set as Bearer token → test protected routes

**Quick test flow:**
1. POST `/auth.php?action=register` → get token
2. GET `/products.php` → see all products
3. POST `/cart.php` with token → add item
4. GET `/cart.php` with token → see cart
5. POST `/orders.php` with token → place order
