USE project_accounts_db;

CREATE TABLE office_expenses (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  voucher_no VARCHAR(20) UNIQUE,
  expense_date DATE NOT NULL,
  category VARCHAR(60) NOT NULL,
  paid_to VARCHAR(150) NOT NULL,
  description VARCHAR(255),
  project_id BIGINT NULL,
  amount DECIMAL(15,2) NOT NULL,
  mode ENUM('Cash','UPI','Bank Transfer','Cheque') NULL,
  reference VARCHAR(80),
  created_by BIGINT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (expense_date),
  FOREIGN KEY (project_id) REFERENCES projects(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

ALTER TABLE advance_adjustments
  ADD COLUMN mode VARCHAR(20) NULL,
  ADD COLUMN office_expense_id BIGINT NULL,
  ADD UNIQUE (office_expense_id),
  ADD FOREIGN KEY (office_expense_id) REFERENCES office_expenses(id);

ALTER TABLE loan_vouchers ADD COLUMN mode VARCHAR(20) NULL;
