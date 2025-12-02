# Eng. Mohamed Gad

# Laravel Flash-Sale Checkout API

A **Flash-Sale Checkout API** built with **Laravel 12**.  
Handles **high concurrency**, temporary holds, orders, and **idempotent payment webhooks**.  
No frontend/UI included.

---

## Assumptions & Invariants

- Finite product stock; overselling prevented using DB + cache locks  
- Holds auto-release stock (~2 min)  
- Orders only from valid holds  
- Webhooks **idempotent** and **order-safe**  
- API versioned under `/api/v1`  

---

## Run App & Tests

### 1. Clone

```bash
git clone <repo-url>
cd laravel-flash-sale-checkout
````

### 2. Make `.env` and update Next: 
**make .env**
```
 cp .env.example .env
```
**update .env**
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE="your_db"
DB_USERNAME=root
DB_PASSWORD="your_db_password"
```
**update phpunit.xml**
```
<env name="DB_CONNECTION" value="mysql"/>
<env name="DB_HOST" value="127.0.0.1"/>
<env name="DB_PORT" value="3306"/>
<env name="DB_DATABASE" value="your_db"/>
<env name="DB_USERNAME" value="root"/>
<env name="DB_PASSWORD" value="your_db_password"/>
```
---

### 3. Composer install
```
composer install
```
---

### 4. Run migrations & seed data

```bash
php artisan migrate
php artisan migrate --seed
```

---

### 5. Generate application key

```bash
php artisan key:generate
```

---

### 6. Run the server

```bash
php artisan serve
```

The API will run at `http://127.0.0.1:8000`.

---

### 7. API Examples (v1) *(Optional: use Postman)*

#### Check product stock

```bash
curl -X GET http://127.0.0.1:8000/api/v1/products/1
```

#### Create multiple holds in parallel (10 requests)

```bash
for i in {1..10}; do
  curl -s -X POST http://127.0.0.1:8000/api/v1/holds \
  -H "Content-Type: application/json" \
  -d '{"product_id":1,"qty":1}'
done
```

#### Create order from a hold

```bash
curl -X POST http://127.0.0.1:8000/api/v1/orders \
-H "Content-Type: application/json" \
-d '{"hold_id": <hold_id>}'
```

#### Simulate payment webhook

```bash
curl -X POST http://127.0.0.1:8000/api/v1/payments/webhook \
-H "Content-Type: application/json" \
-d '{"order_id":<order_id>,"result":"success","idempotency_key":"<unique_key>"}'
```

---

### 8. Run queues and scheduled jobs

```bash
php artisan queue:work
php artisan schedule:work
```

* Ensures **hold expiries** and background processing are handled.

---

### 9. Run tests

```bash
php artisan test
```

Tests include:

1. **Parallel holds (no oversell)**
2. **Hold expiry releases stock**
3. **Webhook idempotency**
4. **Webhook before order creation**

![Screen Shot](docs/TestResultScreenShot.png)

---

## Logs & Metrics

* Laravel logs: `storage/logs/laravel.log`
* Live metrics: `http://127.0.0.1:8000/pulse`
![Screen Shot](docs/LaravelPulse.png)

---

## Notes

* All routes under `/api/v1`
* Holds auto-release (~2 min)
* Payment webhooks are idempotent
