-- XPenz Database Migration: Add period column to budgets table
-- Supports: monthly, quarterly, half_yearly, yearly

ALTER TABLE `budgets` 
ADD COLUMN IF NOT EXISTS `period` VARCHAR(20) NOT NULL DEFAULT 'monthly' AFTER `target_amount`;
