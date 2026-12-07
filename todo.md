vetcare/
│
├── app/
│   │
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── CustomerController.php
│   │   ├── AnimalController.php
│   │   ├── CategoryController.php
│   │   ├── ProductController.php
│   │   ├── OrderController.php
│   │   └── ProfileController.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Customer.php
│   │   ├── Animal.php
│   │   ├── Category.php
│   │   ├── Product.php
│   │   ├── Order.php
│   │   └── OrderLine.php
│   │
│   ├── Middleware/
│   │   ├── AuthMiddleware.php
│   │   └── RoleMiddleware.php
│   │
│   └── Views/
│       │
│       ├── layouts/
│       │   ├── main.php
│       │   └── auth.php
│       │
│       ├── auth/
│       │   ├── login.php
│       │   └── register.php
│       │
│       ├── dashboard/
│       │   └── index.php
│       │
│       ├── customers/
│       │   ├── index.php
│       │   ├── create.php
│       │   ├── show.php
│       │   └── edit.php
│       │
│       ├── animals/
│       │   ├── index.php
│       │   ├── create.php
│       │   ├── show.php
│       │   └── edit.php
│       │
│       ├── categories/
│       │   ├── index.php
│       │   └── form.php
│       │
│       ├── products/
│       │   ├── index.php
│       │   ├── create.php
│       │   ├── show.php
│       │   └── edit.php
│       │
│       ├── orders/
│       │   ├── index.php
│       │   ├── create.php
│       │   └── show.php
│       │
│       └── profile/
│           └── index.php
│
├── config/
│   └── database.php
│
├── database/
│   ├── vetcare.sqlite
│   ├── schema.sql
│   └── seed.sql
│
├── public/
│   ├── index.php
│   └── assets/
│       ├── css/
│       │   ├── style.css
│       │   ├── dashboard.css
│       │   └── auth.css
│       │
│       ├── js/
│       │   └── app.js
│       │
│       └── images/
│
├── routes/
│   └── web.php
│
├── vendor/
│
├── .gitignore
├── composer.json
└── README.md