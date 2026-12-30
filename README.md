# Ansur

Pay later, made clear for students and young workers. One place for every plan, and an early warning for the people who can't keep up. Built with PHP and MySQL.

![A student's home page](assets/shots/student.jpg)

Shopee, TikTok and the rest each show a small monthly amount. None of them shows the total. Ansur adds them up and shows the total as **days of your pay**. A credit analyst sees the same picture as a risk score, with the reason behind every point.

**Why this audience?** People aged 30 and below made 37.9% of Malaysia's buy now, pay later purchases in the first half of 2026, by [Finance Ministry figures](https://www.thestar.com.my/news/nation/2026/10/15/youths-rack-up-rm54bil-in-bnpl-transactions).

"Ansur" comes from *ansuran*, Malay for instalment.

## Run it in XAMPP

1. Copy the `ansur` folder into `C:\xampp\htdocs\`.
2. In the XAMPP Control Panel, start **Apache** and **MySQL**.
3. Open `http://localhost/ansur/` and press **Create the database**. You don't need phpMyAdmin.
4. Press **Sign in** and choose a demo account. The password for all of them is `Demo@1234`.

| Role | Email |
|---|---|
| Student | student@example.com |
| Working customer | customer@example.com |
| Credit analyst | analyst@example.com |
| Admin | admin@example.com |

Needs PHP 8.1 or later. If your MySQL has a password, put it in `includes/config.php`. To start again with fresh data, open `http://localhost/ansur/setup.php`.

## Update from an older version

Copy the new files over the old folder and open the site. It adds what is missing to your database and keeps your data.

## Try one story from start to finish

1. Sign in as the **Working customer**. Open **If I buy this**, type RM900, and watch the month fill up. Press **Sleep on it** instead of buying.
2. Sign out, then sign in as the **Credit analyst**. Open **Customers**, choose Danish Hakimi, and read why he scores what he does. Offer him a payment plan.
3. Go back in as the **Working customer** and accept the offer.
4. Sign in as the **Admin**. Open **Warning signs**, change a number, and save. Everyone is scored again.

To see two users at once, open a second window in Incognito mode.

![If I buy this](assets/shots/whatif.jpg)

## What each role can do

**Student or working customer:** register as either one and get wording, payday and prices that fit. See what is left for each day and how many payments in a row were on time. Put things on a **Sleep on it** list and see how much you saved by skipping them (staff can't see this list). Also: add, edit and delete plans from any app, record and undo payments, test a purchase before making it, buy with Ansur PayLater, accept or refuse a payment plan, and choose whether the analyst may see plans from other apps.

**Credit analyst:** compare students with working people, see who needs help first, read the reasons behind each score, send reminders, change or pause a limit, offer a payment plan, keep notes, compare scores before and after each action, and export a CSV.

**Admin:** everything an analyst can do, plus warning signs, pay later apps, users and the audit log.

![Analyst dashboard](assets/shots/dashboard.jpg)

## The warning signs

Points add up to a score out of 100. From 25 is **watch**, from 50 is **act now**.

| Sign | Watch | Serious |
|---|---|---|
| Late right now | 1 day, 25 points | 30 days, 45 points |
| Keeps paying late | 2 times, 10 points | 4 times, 20 points |
| Pay is already spoken for | 20% of pay, 12 points | 35% of pay, 25 points |
| Buying before finishing | 3 new plans in 30 days, 10 points | 5 plans, 20 points |
| Spread across many apps | 3 apps, 10 points | 4 apps, 15 points |
| Limit nearly used up | 80%, 8 points | 95%, 15 points |
| Food and bills on pay later | 2 purchases in 60 days, 12 points | 4 purchases, 20 points |

## Database

15 tables, 2 views, 1 stored procedure and 4 triggers. See [`database/schema.sql`](database/schema.sql).

```mermaid
erDiagram
  users ||--o| customers : "is a"
  customers ||--o{ plans : has
  customers ||--o{ wishes : "sleeps on"
  providers ||--o{ plans : "is used for"
  plans ||--|{ instalments : "is split into"
  instalments ||--o{ payments : receives
  customers ||--o{ risk_scores : "is scored each day"
  risk_scores ||--o{ risk_hits : "is explained by"
  risk_rules ||--o{ risk_hits : causes
  customers ||--o{ actions : "is helped by"
  users ||--o{ actions : takes
  users ||--o{ notifications : receives
  users ||--o{ audit_log : makes
```

- **`sp_score`** scores one person or everyone, for today or any past day.
- **`v_instalments` and `v_position`** work out what is late and what is owed, so every page shows the same number.
- **Triggers** update an instalment when a payment is added or removed, close a finished plan, and record changes to limits and rules.

## Check the calculations

Run `C:\xampp\php\php.exe tests\run.php` from the `ansur` folder. It makes a test customer, checks 42 answers, then removes everything it added.

## Limits

- The people and numbers are made up. No real money moves, and it doesn't connect to any pay later app.
- The warning signs are judgment calls, not a model trained on real defaults. With real data, the first job would be to test which signs come before a missed payment.
- "Did it help?" compares before and after. It can't prove that a reminder worked. That needs a group who didn't get one.
- App names belong to their owners, who have no part in this project.
- Fonts: Unbounded and Plus Jakarta Sans, under the SIL Open Font License (`assets/`).
