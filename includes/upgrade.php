<?php
// Adds what a newer version needs to a database made by an older one. Nothing is deleted.
declare(strict_types=1);
function upgrade(PDO $p): void {
    $new = fn() => (bool) $p->query("SHOW COLUMNS FROM customers LIKE 'life'")->fetch();
    try { if ($new()) return; } catch (PDOException) { return; }                                            // up to date, or not set up yet
    $p->query("SELECT GET_LOCK('ansur_upgrade', 20)")->fetchAll(); if ($new()) return;                       // two pages at once: the second one waits
    $p->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS wishes (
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
) ENGINE=InnoDB
SQL);
    $p->exec("ALTER TABLE customers ADD life ENUM('student','working') NOT NULL DEFAULT 'working', ADD payday TINYINT NOT NULL DEFAULT 25, ADD treat_name VARCHAR(40) NOT NULL DEFAULT 'bubble tea', ADD treat_price DECIMAL(6,2) NOT NULL DEFAULT 12, ADD CHECK (payday BETWEEN 1 AND 31 AND treat_price > 0)");     // last, because this is what marks the upgrade as finished
    $p->query("SELECT RELEASE_LOCK('ansur_upgrade')")->fetchAll();
}
