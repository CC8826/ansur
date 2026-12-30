-- Ansur: 15 tables, 2 views, 1 stored procedure, 4 triggers. MySQL 8 or MariaDB 10.4+.
-- setup.php runs this file for you.

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','analyst','admin') NOT NULL DEFAULT 'customer',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Money details, only for users who are customers
CREATE TABLE customers (
  customer_id INT PRIMARY KEY,
  monthly_income DECIMAL(10,2) NOT NULL DEFAULT 0,
  fixed_costs DECIMAL(10,2) NOT NULL DEFAULT 0,
  credit_limit DECIMAL(10,2) NOT NULL DEFAULT 500,
  limit_state ENUM('open','paused') NOT NULL DEFAULT 'open',
  share_external TINYINT(1) NOT NULL DEFAULT 0,          -- 1 = the analyst may see plans from other apps
  life ENUM('student','working') NOT NULL DEFAULT 'working',
  payday TINYINT NOT NULL DEFAULT 25,                    -- day of the month the money comes in
  treat_name VARCHAR(40) NOT NULL DEFAULT 'bubble tea',  -- their usual treat, used to picture a price
  treat_price DECIMAL(6,2) NOT NULL DEFAULT 12,
  CHECK (payday BETWEEN 1 AND 31 AND treat_price > 0),
  CHECK (monthly_income >= 0 AND fixed_costs >= 0 AND credit_limit >= 0),
  FOREIGN KEY (customer_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE providers (
  provider_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  is_own TINYINT(1) NOT NULL DEFAULT 0,                  -- 1 = our own pay later
  monthly_fee DECIMAL(5,2) NOT NULL DEFAULT 0,           -- percent of the price, each month
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE plans (
  plan_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  provider_id INT NOT NULL,
  item VARCHAR(120) NOT NULL,
  category ENUM('Fashion','Gadgets','Beauty','Home','Food and groceries','Bills','Travel','Other') NOT NULL DEFAULT 'Other',
  amount DECIMAL(10,2) NOT NULL,
  months TINYINT NOT NULL,
  monthly_fee DECIMAL(5,2) NOT NULL DEFAULT 0,
  bought_on DATE NOT NULL,
  status ENUM('active','settled','replaced') NOT NULL DEFAULT 'active',
  closed_on DATE NULL,
  replaces_plan_id INT NULL,                             -- set when this plan came from a payment plan offer
  CHECK (amount > 0 AND months BETWEEN 1 AND 36),
  FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
  FOREIGN KEY (provider_id) REFERENCES providers(provider_id),
  FOREIGN KEY (replaces_plan_id) REFERENCES plans(plan_id) ON DELETE SET NULL,
  INDEX (customer_id, status), INDEX (bought_on)
) ENGINE=InnoDB;

-- Things a customer wants but is sleeping on. Private: staff never see these.
CREATE TABLE wishes (
  wish_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  item VARCHAR(120) NOT NULL,
  category ENUM('Fashion','Gadgets','Beauty','Home','Food and groceries','Bills','Travel','Other') NOT NULL DEFAULT 'Other',
  amount DECIMAL(10,2) NOT NULL,
  months TINYINT NOT NULL DEFAULT 3,
  status ENUM('waiting','skipped','bought') NOT NULL DEFAULT 'waiting',
  wait_until DATETIME NOT NULL,
  told TINYINT(1) NOT NULL DEFAULT 0,                    -- 1 = they were told the wait is over
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (amount > 0 AND months BETWEEN 1 AND 36),
  FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
  INDEX (customer_id, status)
) ENGINE=InnoDB;

CREATE TABLE instalments (
  instalment_id INT AUTO_INCREMENT PRIMARY KEY,
  plan_id INT NOT NULL,
  seq TINYINT NOT NULL,
  due_date DATE NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  paid DECIMAL(10,2) NOT NULL DEFAULT 0,                 -- kept up to date by the payment triggers
  UNIQUE (plan_id, seq), INDEX (due_date),
  CHECK (amount > 0 AND paid >= 0 AND paid <= amount),
  FOREIGN KEY (plan_id) REFERENCES plans(plan_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  instalment_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method VARCHAR(30) NOT NULL,
  paid_on DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (amount > 0), INDEX (instalment_id, paid_on),
  FOREIGN KEY (instalment_id) REFERENCES instalments(instalment_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- The warning signs. An admin can change every number.
CREATE TABLE risk_rules (
  code VARCHAR(12) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  reason VARCHAR(160) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  watch_at DECIMAL(8,2) NOT NULL,                        -- small warning from here
  watch_points TINYINT UNSIGNED NOT NULL,
  serious_at DECIMAL(8,2) NOT NULL,                      -- big warning from here
  serious_points TINYINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order TINYINT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE settings (setting_key VARCHAR(30) PRIMARY KEY, setting_value DECIMAL(10,2) NOT NULL, label VARCHAR(120) NOT NULL) ENGINE=InnoDB;

-- One risk score per customer per day, so we can see it rise and fall
CREATE TABLE risk_scores (
  score_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  scored_on DATE NOT NULL,
  score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  band ENUM('calm','watch','act') NOT NULL DEFAULT 'calm',
  owed DECIMAL(10,2) NOT NULL DEFAULT 0,
  overdue DECIMAL(10,2) NOT NULL DEFAULT 0,
  UNIQUE (customer_id, scored_on), INDEX (scored_on, band),
  FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Why the customer got that score
CREATE TABLE risk_hits (
  score_id INT NOT NULL,
  code VARCHAR(12) NOT NULL,
  value DECIMAL(10,2) NOT NULL,
  points TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (score_id, code),
  FOREIGN KEY (score_id) REFERENCES risk_scores(score_id) ON DELETE CASCADE,
  FOREIGN KEY (code) REFERENCES risk_rules(code)
) ENGINE=InnoDB;

CREATE TABLE actions (
  action_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  staff_id INT NULL,
  kind ENUM('remind','limit','pause','reopen','offer','note') NOT NULL,
  detail VARCHAR(255) NOT NULL,
  score_then TINYINT UNSIGNED NOT NULL DEFAULT 0,
  overdue_then DECIMAL(10,2) NOT NULL DEFAULT 0,
  plan_id INT NULL,                                      -- the plan an offer is about
  offer_months TINYINT NULL,
  offer_state ENUM('open','accepted','declined') NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (customer_id, created_at),
  FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id) REFERENCES users(user_id) ON DELETE SET NULL,
  FOREIGN KEY (plan_id) REFERENCES plans(plan_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(120) NOT NULL, body VARCHAR(255) NOT NULL, link VARCHAR(120) NOT NULL DEFAULT '',
  is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (user_id, is_read),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  audit_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, action VARCHAR(30) NOT NULL, entity VARCHAR(30) NOT NULL, entity_id INT NULL, details VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (created_at), FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE login_attempts (attempt_id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL, ip_address VARCHAR(45) NOT NULL, attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (email, attempted_at)) ENGINE=InnoDB;

-- Every instalment with its plan. "seen" = the analyst is allowed to see it.
CREATE VIEW v_instalments AS
SELECT i.instalment_id, i.plan_id, i.seq, i.due_date, i.amount, i.paid, i.amount - i.paid AS left_to_pay,
       IF(i.paid < i.amount AND i.due_date < CURDATE(), DATEDIFF(CURDATE(), i.due_date), 0) AS days_late,
       p.customer_id, p.item, p.category, p.months, p.status, p.provider_id, r.name AS provider, r.is_own,
       IF(r.is_own = 1 OR c.share_external = 1, 1, 0) AS seen
FROM instalments i
JOIN plans p ON p.plan_id = i.plan_id AND p.status <> 'replaced'
JOIN providers r ON r.provider_id = p.provider_id
JOIN customers c ON c.customer_id = p.customer_id;

-- Where each customer stands today. Worked out live, so it can never be out of date.
CREATE VIEW v_position AS
SELECT c.customer_id,
       COALESCE(SUM(v.left_to_pay), 0) AS owed,
       COALESCE(SUM(IF(v.days_late > 0, v.left_to_pay, 0)), 0) AS overdue,
       COALESCE(SUM(IF(v.due_date <= CURDATE() + INTERVAL 30 DAY, v.left_to_pay, 0)), 0) AS due_30,
       COALESCE(SUM(IF(v.is_own = 1, v.left_to_pay, 0)), 0) AS owed_own,
       COALESCE(SUM(IF(v.seen = 1, v.left_to_pay, 0)), 0) AS owed_seen,
       COALESCE(SUM(IF(v.seen = 1 AND v.days_late > 0, v.left_to_pay, 0)), 0) AS overdue_seen,
       COALESCE(SUM(IF(v.seen = 1 AND v.due_date <= CURDATE() + INTERVAL 30 DAY, v.left_to_pay, 0)), 0) AS due_30_seen,
       COALESCE(MAX(v.days_late), 0) AS days_late,
       COALESCE(MAX(IF(v.seen = 1, v.days_late, 0)), 0) AS days_late_seen,
       COUNT(DISTINCT IF(v.left_to_pay > 0, v.plan_id, NULL)) AS open_plans,
       COUNT(DISTINCT IF(v.left_to_pay > 0, v.provider_id, NULL)) AS apps
FROM customers c LEFT JOIN v_instalments v ON v.customer_id = c.customer_id
GROUP BY c.customer_id;

DELIMITER $$
-- A payment updates its instalment, and closes the plan when nothing is left
CREATE TRIGGER trg_payment_added AFTER INSERT ON payments FOR EACH ROW
BEGIN
  DECLARE pid INT;
  UPDATE instalments SET paid = paid + NEW.amount WHERE instalment_id = NEW.instalment_id;
  SELECT plan_id INTO pid FROM instalments WHERE instalment_id = NEW.instalment_id;
  IF NOT EXISTS (SELECT 1 FROM instalments WHERE plan_id = pid AND paid < amount) THEN
    UPDATE plans SET status = 'settled', closed_on = NEW.paid_on WHERE plan_id = pid AND status = 'active';
  END IF;
END$$
CREATE TRIGGER trg_payment_removed AFTER DELETE ON payments FOR EACH ROW
BEGIN
  UPDATE instalments SET paid = paid - OLD.amount WHERE instalment_id = OLD.instalment_id;
  UPDATE plans p JOIN instalments i ON i.plan_id = p.plan_id SET p.status = 'active', p.closed_on = NULL WHERE i.instalment_id = OLD.instalment_id AND p.status = 'settled';
END$$
-- Limit and rule changes are logged even if someone makes them by hand in phpMyAdmin
CREATE TRIGGER trg_limit_changed AFTER UPDATE ON customers FOR EACH ROW
BEGIN
  IF OLD.credit_limit <> NEW.credit_limit OR OLD.limit_state <> NEW.limit_state THEN
    INSERT INTO audit_log (user_id, action, entity, entity_id, details)
    VALUES (@app_user, 'limit', 'customer', NEW.customer_id, CONCAT('RM', OLD.credit_limit, ' ', OLD.limit_state, ' to RM', NEW.credit_limit, ' ', NEW.limit_state));
  END IF;
END$$
CREATE TRIGGER trg_rule_changed AFTER UPDATE ON risk_rules FOR EACH ROW
BEGIN
  IF OLD.watch_at <> NEW.watch_at OR OLD.serious_at <> NEW.serious_at OR OLD.watch_points <> NEW.watch_points OR OLD.serious_points <> NEW.serious_points OR OLD.is_active <> NEW.is_active THEN
    INSERT INTO audit_log (user_id, action, entity, details)
    VALUES (@app_user, 'rule', 'risk rule', CONCAT(NEW.name, ': watch ', NEW.watch_at, ' (', NEW.watch_points, ' pts), serious ', NEW.serious_at, ' (', NEW.serious_points, ' pts)', IF(NEW.is_active = 1, '', ', off')));
  END IF;
END$$

-- Scores customers for one day. p_customer NULL = everyone.
-- It rebuilds what was true on that day from the payments, so past days are real, not guessed.
CREATE PROCEDURE sp_score(IN p_day DATE, IN p_customer INT)
BEGIN
  DROP TEMPORARY TABLE IF EXISTS t_inst;
  DROP TEMPORARY TABLE IF EXISTS t_sign;
  CREATE TEMPORARY TABLE t_inst AS
    SELECT p.customer_id, p.plan_id, p.provider_id, r.is_own, i.instalment_id, i.due_date, i.amount,
           i.amount - COALESCE((SELECT SUM(y.amount) FROM payments y WHERE y.instalment_id = i.instalment_id AND y.paid_on <= p_day), 0) AS owing,
           (SELECT MAX(y.paid_on) FROM payments y WHERE y.instalment_id = i.instalment_id AND y.paid_on <= p_day) AS last_paid
    FROM plans p JOIN instalments i ON i.plan_id = p.plan_id JOIN providers r ON r.provider_id = p.provider_id JOIN customers c ON c.customer_id = p.customer_id
    WHERE p.bought_on <= p_day AND (r.is_own = 1 OR c.share_external = 1) AND (p_customer IS NULL OR p.customer_id = p_customer)
      AND NOT (p.status = 'replaced' AND p.closed_on <= p_day);

  -- One row per customer per warning sign
  CREATE TEMPORARY TABLE t_sign (customer_id INT NOT NULL, code VARCHAR(12) NOT NULL, value DECIMAL(10,2) NOT NULL);
  INSERT INTO t_sign SELECT customer_id, 'LATE', MAX(DATEDIFF(p_day, due_date)) FROM t_inst WHERE owing > 0 AND due_date < p_day GROUP BY customer_id;
  -- Up to two days late is forgiven
  INSERT INTO t_sign SELECT customer_id, 'SLIPS', COUNT(*) FROM t_inst WHERE owing <= 0 AND last_paid > due_date + INTERVAL 2 DAY AND last_paid > p_day - INTERVAL 90 DAY GROUP BY customer_id;
  INSERT INTO t_sign SELECT t.customer_id, 'BURDEN', LEAST(999, SUM(t.owing) / c.monthly_income * 100) FROM t_inst t JOIN customers c ON c.customer_id = t.customer_id WHERE t.owing > 0 AND t.due_date <= p_day + INTERVAL 30 DAY AND c.monthly_income > 0 GROUP BY t.customer_id, c.monthly_income;
  INSERT INTO t_sign SELECT customer_id, 'APPS', COUNT(DISTINCT provider_id) FROM t_inst WHERE owing > 0 GROUP BY customer_id;
  INSERT INTO t_sign SELECT t.customer_id, 'MAXED', LEAST(999, SUM(t.owing) / c.credit_limit * 100) FROM t_inst t JOIN customers c ON c.customer_id = t.customer_id WHERE t.is_own = 1 AND t.owing > 0 AND c.credit_limit > 0 GROUP BY t.customer_id, c.credit_limit;
  INSERT INTO t_sign SELECT p.customer_id, 'STACK', COUNT(*) FROM plans p JOIN providers r ON r.provider_id = p.provider_id JOIN customers c ON c.customer_id = p.customer_id
    WHERE p.bought_on > p_day - INTERVAL 30 DAY AND p.bought_on <= p_day AND p.replaces_plan_id IS NULL AND (r.is_own = 1 OR c.share_external = 1) AND (p_customer IS NULL OR p.customer_id = p_customer) GROUP BY p.customer_id;
  INSERT INTO t_sign SELECT p.customer_id, 'BASICS', COUNT(*) FROM plans p JOIN providers r ON r.provider_id = p.provider_id JOIN customers c ON c.customer_id = p.customer_id
    WHERE p.category IN ('Food and groceries', 'Bills') AND p.bought_on > p_day - INTERVAL 60 DAY AND p.bought_on <= p_day AND (r.is_own = 1 OR c.share_external = 1) AND (p_customer IS NULL OR p.customer_id = p_customer) GROUP BY p.customer_id;

  DELETE FROM risk_scores WHERE scored_on = p_day AND (p_customer IS NULL OR customer_id = p_customer);
  INSERT INTO risk_scores (customer_id, scored_on, owed, overdue)
    SELECT c.customer_id, p_day, COALESCE(SUM(t.owing), 0), COALESCE(SUM(IF(t.due_date < p_day, t.owing, 0)), 0)
    FROM customers c LEFT JOIN t_inst t ON t.customer_id = c.customer_id WHERE p_customer IS NULL OR c.customer_id = p_customer GROUP BY c.customer_id;
  INSERT INTO risk_hits (score_id, code, value, points)
    SELECT s.score_id, g.code, g.value, IF(g.value >= k.serious_at, k.serious_points, k.watch_points)
    FROM t_sign g JOIN risk_rules k ON k.code = g.code AND k.is_active = 1 AND g.value >= k.watch_at JOIN risk_scores s ON s.customer_id = g.customer_id AND s.scored_on = p_day;
  UPDATE risk_scores s SET score = LEAST(100, COALESCE((SELECT SUM(h.points) FROM risk_hits h WHERE h.score_id = s.score_id), 0)) WHERE s.scored_on = p_day AND (p_customer IS NULL OR s.customer_id = p_customer);
  UPDATE risk_scores SET band = CASE WHEN score >= (SELECT setting_value FROM settings WHERE setting_key = 'act_from') THEN 'act' WHEN score >= (SELECT setting_value FROM settings WHERE setting_key = 'watch_from') THEN 'watch' ELSE 'calm' END
    WHERE scored_on = p_day AND (p_customer IS NULL OR customer_id = p_customer);
  DROP TEMPORARY TABLE t_inst;
  DROP TEMPORARY TABLE t_sign;
END$$
DELIMITER ;

INSERT INTO settings VALUES ('watch_from', 25, 'Watch from this score'), ('act_from', 50, 'Act now from this score'), ('tight_at', 20, 'Tight when pay later takes this % of pay'), ('heavy_at', 30, 'Too much when pay later takes this % of pay');
INSERT INTO risk_rules (code, name, reason, unit, watch_at, watch_points, serious_at, serious_points, sort_order) VALUES
('LATE', 'Late right now', 'A payment is already missed, so the next one is in doubt.', 'days late', 1, 25, 30, 45, 1),
('SLIPS', 'Keeps paying late', 'They pay in the end, but the gap between bills and money is shrinking.', 'late payments', 2, 10, 4, 20, 2),
('BURDEN', 'Pay is already spoken for', 'Too much of next month’s pay is promised to pay later.', '% of pay', 20, 12, 35, 25, 3),
('STACK', 'Buying before finishing', 'New plans are being added faster than old ones are paid off.', 'new plans in 30 days', 3, 10, 5, 20, 4),
('APPS', 'Spread across many apps', 'No single app can see the full amount owed.', 'apps', 3, 10, 4, 15, 5),
('MAXED', 'Limit nearly used up', 'There is no room left for a surprise.', '% of limit', 80, 8, 95, 15, 6),
('BASICS', 'Food and bills on pay later', 'Borrowing for basics often means the money ran out before the month did.', 'purchases in 60 days', 2, 12, 4, 20, 7);
