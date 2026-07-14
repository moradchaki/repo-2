# Database UML — Mac Store

## User & Role Model

```mermaid
classDiagram
    class User {
        +int id
        +string email
        +string password
        +json roles
        +string firstname
        +string lastname
        +string phone
        +bool isVerified
        +datetime createdAt
        +datetime updatedAt
        +getRoles() array
        +getUserIdentifier() string
    }

    class Address {
        +int id
        +string label
        +string street
        +string city
        +string postalCode
        +string country
        +bool isDefault
        +datetime createdAt
    }

    class Profile {
        +int id
        +string avatarUrl
        +date birthDate
        +string preferredLanguage
        +bool newsletterSubscribed
        +datetime createdAt
        +datetime updatedAt
    }

    class Product {
        +int id
        +string name
        +string slug
        +string description
        +float price
        +float compareAtPrice
        +string sku
        +int stock
        +bool isActive
        +datetime createdAt
        +datetime updatedAt
    }

    class Category {
        +int id
        +string name
        +string slug
        +string description
        +int position
        +datetime createdAt
    }

    class ProductCategory {
        +int productId
        +int categoryId
    }

    class ProductImage {
        +int id
        +string url
        +string alt
        +int position
        +datetime createdAt
    }

    class Order {
        +int id
        +string reference
        +float subtotal
        +float tax
        +float shippingCost
        +float total
        +string status
        +string paymentMethod
        +string paymentStatus
        +datetime createdAt
        +datetime updatedAt
    }

    class OrderItem {
        +int id
        +string productName
        +string productSku
        +float unitPrice
        +int quantity
        +float total
    }

    class Cart {
        +int id
        +datetime createdAt
        +datetime updatedAt
    }

    class CartItem {
        +int id
        +int quantity
        +datetime addedAt
    }

    class Review {
        +int id
        +int rating
        +string title
        +string comment
        +bool isApproved
        +datetime createdAt
    }

    class RoleHierarchy {
        +string role
        +string parent
    }

    %% ─── Role Matrix ──────────────────────────────────────────────
    note for User "roles: json array
    ROLE_USER      – browse, purchase, manage profile
    ROLE_ADMIN     – manage products, orders, users
    ROLE_SUPER_ADMIN – full system access"

    %% ─── User relationships ──────────────────────────────────────
    User "1" --> "*" Address : has
    User "1" --> "1" Profile : has
    User "1" --> "*" Order : places
    User "1" --> "*" Review : writes
    User "1" --> "1" Cart : owns

    %% ─── Order relationships ─────────────────────────────────────
    Order "1" --> "*" OrderItem : contains
    Order "1" --> "1" Address : ships to

    %% ─── Product relationships ───────────────────────────────────
    Product "1" --> "*" ProductImage : has
    Product "*" --> "*" Category : categorized via
    ProductCategory "1" --> "1" Product
    ProductCategory "1" --> "1" Category
    Product "1" --> "*" Review : receives
    Product "*" --> "*" OrderItem : referenced in

    %% ─── Cart relationships ──────────────────────────────────────
    Cart "1" --> "*" CartItem : contains
    CartItem "*" --> "1" Product : references

    %% ─── Role hierarchy relationships ────────────────────────────
    RoleHierarchy "1" --> "1" RoleHierarchy : extends
```

## Role Definitions

| Role | Permissions |
|------|-----------|
| `ROLE_USER` | Browse products, manage own profile/addresses, place orders, write reviews |
| `ROLE_ADMIN` | Manage products/categories/orders, moderate reviews, view users |
| `ROLE_SUPER_ADMIN` | Full system access, manage admins, system configuration |

## Role Inheritance

```
ROLE_SUPER_ADMIN → ROLE_ADMIN → ROLE_USER
```

Each role inherits permissions from the role to its right. A `ROLE_ADMIN` implicitly has `ROLE_USER` permissions.

## Notes

- **Roles are stored as a JSON array** on the `User` entity (`user.roles`), the standard Symfony approach.
- The `RoleHierarchy` entity is optional — Symfony's `security.role_hierarchy` config can define it without a database table.
- A normalized `Role` entity (with `ManyToMany` relation) can be substituted if per-role metadata (description, custom permissions) is needed.
