-- Migration: Guest Booking System - MINIMAL CHANGES ONLY
-- Date: 2026-04-12
-- Changes: Only add code_reservation and make user_id nullable - NO OTHER MODIFICATIONS

-- Step 1: Make user_id nullable (allows guest bookings with NULL user_id)
ALTER TABLE reservations MODIFY COLUMN user_id INT(11) NULL;

-- Step 2: Add code_reservation column for guest tracking
ALTER TABLE reservations 
ADD COLUMN IF NOT EXISTS code_reservation VARCHAR(20) UNIQUE AFTER id;

-- Step 3: Create index on code for fast lookups
CREATE INDEX IF NOT EXISTS idx_code_reservation ON reservations(code_reservation);
