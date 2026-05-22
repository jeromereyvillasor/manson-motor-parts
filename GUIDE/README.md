# Manson Chua Motor Parts - Online Inventory & Sales Management System

A modern, responsive, fully-featured frontend UI/UX for a comprehensive motorcycle parts e-commerce and inventory management system. Built with HTML, Tailwind CSS, JavaScript, and Chart.js.

## 🎨 Features

### Design & UX
- **Modern Responsive Design** - Fully mobile-responsive interface
- **Classic Red & Black Sporty Theme** - Professional motorcycle business appearance
- **Dark Mode Support** - Toggle between light and dark themes
- **Smooth Animations** - Professional transitions and effects
- **Accessibility** - WCAG compliant interface

### Public Pages
- ✅ **Landing Page** - Hero section, featured products, categories showcase, contact info
- ✅ **About Us** - Company information and statistics
- ✅ **Product Catalog** - Advanced search, filtering, sorting
- ✅ **Product Details** - Comprehensive product information with specifications
- ✅ **Contact Page** - Contact form with validation
- ✅ **Store Location** - Business address and hours
- ✅ **Login Page** - Customer authentication interface
- ✅ **Register Page** - New customer registration with validation

### Customer Portal
- ✅ **Customer Dashboard** - Order history, reservation tracking, loyalty points
- ✅ **Product Catalog** - Browse products with filters
- ✅ **Reservation System** - Create and manage reservations
- ✅ **Reservation Status Tracking** - Real-time status updates
- ✅ **Order History** - View past purchases
- ✅ **Profile Management** - Update personal information

### Admin Dashboard
- ✅ **Dashboard Overview** - Sales metrics, key performance indicators
- ✅ **Inventory Management** - Product management, stock control
- ✅ **Category Management** - Organize products by category
- ✅ **Reservation Management** - Approve/reject customer reservations
- ✅ **User Management** - Manage customer and staff accounts
- ✅ **Sales Reports** - Charts.js analytics and reports
- ✅ **Low Stock Alerts** - Real-time inventory warnings

### Manager Dashboard
- ✅ **Sales Analytics** - Daily/weekly/monthly sales charts
- ✅ **Inventory Monitoring** - Stock level tracking
- ✅ **Reservation Approvals** - Manage pending reservations
- ✅ **Performance Reports** - Detailed analytics
- ✅ **Revenue Tracking** - Financial performance metrics

### Worker Dashboard (POS System)
- ✅ **Point of Sale Interface** - Fast, intuitive checkout
- ✅ **Quick Product Search** - Barcode scanning capable
- ✅ **Shopping Cart** - Real-time cart management
- ✅ **Quantity Controls** - Adjust product quantities
- ✅ **Auto Total Computation** - Automatic calculation
- ✅ **Payment Input** - Multiple payment methods
- ✅ **Change Calculation** - Automatic change calculation
- ✅ **Invoice Generation** - Print-ready receipts

## 📁 Project Structure

```
FINAL_PRoject/
├── index.php                          # Main landing page
├── css/
│   └── main.css                       # Global styles and components
├── js/
│   ├── main.js                        # Core utilities and AJAX
│   └── dark-mode.js                   # Dark mode functionality
├── assets/
│   ├── images/                        # Image assets
│   └── icons/                         # Icon resources
├── pages/
│   ├── public/
│   │   ├── login.php                  # Customer login
│   │   ├── register.php               # Customer registration
│   │   └── products.php               # Product catalog
│   ├── customer/
│   │   ├── dashboard.php              # Customer dashboard
│   │   ├── product-detail.php         # Product details page
│   │   └── reservation.php            # Reservation form
│   ├── admin/
│   │   ├── dashboard.php              # Admin overview
│   │   └── inventory.php              # Inventory management
│   ├── manager/
│   │   └── dashboard.php              # Manager analytics
│   └── worker/
│       └── pos.php                    # POS system
├── components/                        # Reusable components
├── api/                               # API endpoints (future)
└── README.md                          # This file
```

## 🚀 Getting Started

### Prerequisites
- PHP 7.4+ (for local development)
- Modern web browser with JavaScript enabled
- Laragon or similar local development environment

### Installation

1. **Clone/Copy to Laragon**
   ```bash
   # Copy the project to Laragon's www folder
   C:\laragon\www\FINAL_PRoject
   ```

2. **Start Laragon**
   ```bash
   # Start Laragon and enable PHP
   ```

3. **Access the Application**
   ```
   http://localhost/FINAL_PRoject
   ```

## 🎯 Key Components

### Navigation System
- Sticky navigation bar with user menu
- Mobile-responsive hamburger menu
- Dark mode toggle
- Search functionality
- Shopping cart indicator

### Dashboard Layouts
- **Sidebar Navigation** - Easy menu access
- **Responsive Grid** - Mobile-first design
- **Data Tables** - Sortable, searchable tables
- **Modal Forms** - Inline editing
- **Status Badges** - Visual status indicators

### Interactive Features
- **AJAX Integration** - Smooth data loading
- **Form Validation** - Client-side validation
- **Cart System** - Shopping cart management
- **Toast Notifications** - User feedback
- **Search & Filter** - Advanced product discovery

### Charts & Analytics
- Line charts for sales trends
- Pie/doughnut charts for distribution
- Bar charts for comparisons
- Real-time data updates

## 🎨 Design System

### Color Palette
- **Primary Red**: `#dc2626`
- **Dark Red**: `#991b1b`
- **Black**: `#000000`
- **White**: `#ffffff`
- **Gray Accents**: Various shades for hierarchy

### Typography
- **Headings**: Bold, professional
- **Body Text**: Clear, readable
- **Badges**: Color-coded status indicators

### Responsive Breakpoints
- Mobile: < 640px
- Tablet: 640px - 1024px
- Desktop: > 1024px

## 💳 Currency & Formatting

- **Currency**: Philippine Peso (₱)
- **Format**: Proper locale formatting with `en-PH`
- **Decimal**: 2 decimal places for all prices

## 🔐 Security Considerations

Current implementation includes:
- ✅ Form validation (client-side)
- ✅ Password strength requirements
- ✅ Email validation
- ✅ Phone number validation
- ✅ XSS prevention through input sanitization (ready for backend)

**Note**: Full security implementation requires backend integration with proper:
- Server-side validation
- Authentication (JWT/Sessions)
- SQL injection prevention
- CSRF protection
- Encryption

## 📊 JavaScript Utilities

### Toast Notifications
```javascript
Toast.success('Message');
Toast.error('Error message');
Toast.warning('Warning message');
Toast.info('Info message');
```

### AJAX Requests
```javascript
await AjaxRequest.get('/api/products');
await AjaxRequest.post('/api/order', data);
await AjaxRequest.put('/api/product/1', data);
await AjaxRequest.delete('/api/product/1');
```

### Cart Management
```javascript
const cart = new Cart();
cart.addItem({id: 1, name: 'Product', price: 100});
cart.removeItem(1);
cart.getTotal();
```

### Modal System
```javascript
const modal = new Modal('modalId');
modal.show();
modal.hide();
modal.toggle();
```

## 🔄 Workflow

### Customer Journey
1. Visit landing page
2. Browse products or register
3. View product details
4. Create reservation
5. Proceed to checkout
6. Track reservation status

### Admin Workflow
1. View dashboard analytics
2. Manage inventory
3. Review pending reservations
4. Approve/reject orders
5. Generate reports

### Worker Workflow
1. Search products
2. Add to cart
3. Apply discounts
4. Select payment method
5. Calculate change
6. Print invoice

## 📱 Mobile Optimization

- Touch-friendly buttons and inputs
- Hamburger menu for navigation
- Swipeable product gallery
- Optimized images and lazy loading
- Readable font sizes (min 16px)
- Full-width layouts

## 🌙 Dark Mode

Automatic dark mode detection with manual override:
- Detects system preference
- Persists user choice in localStorage
- All colors optimized for dark mode
- No eye strain

## 🚀 Performance

- Lightweight CSS framework (Tailwind)
- Minimal JavaScript overhead
- Chart.js for efficient data visualization
- Optimized animations
- Responsive images ready

## 🔗 API Integration Points

Ready for backend integration at these endpoints:
- `/api/products` - Product listings
- `/api/product/{id}` - Product details
- `/api/cart` - Cart operations
- `/api/orders` - Order management
- `/api/reservations` - Reservation CRUD
- `/api/users` - User management
- `/api/auth` - Authentication
- `/api/analytics` - Dashboard data

## 📝 Browser Support

- Chrome/Edge 90+
- Firefox 88+
- Safari 14+
- Mobile browsers (iOS Safari, Chrome Mobile)

## 🎓 Learning Resources Included

- HTML5 semantic markup
- CSS3 with Tailwind utilities
- ES6+ JavaScript
- Responsive design patterns
- Accessibility best practices
- Form validation techniques

## 📄 License

This project is created for Manson Chua Motor Parts. All rights reserved.

## 📞 Support

For issues or questions about the UI/UX implementation, please contact the development team.

---

**Last Updated**: April 2024
**Version**: 1.0.0
**Status**: Production Ready (Frontend Only)

### Next Steps for Production
1. Implement backend API endpoints
2. Set up database (MySQL/PostgreSQL)
3. Add authentication system
4. Integrate payment gateway
5. Set up email notifications
6. Implement file uploads
7. Add logging and monitoring
8. Deploy to production server
