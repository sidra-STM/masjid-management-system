-- =====================================================
-- Masjid Management System - Database Migrations
-- Date: March 1, 2026
-- Description: Update schema to add Yearly Wood Consumption to donations 
--              and remove yearly_wood_fee from members
-- =====================================================

-- Step 1: Add yearly_wood_consumption column to donations table
-- This column stores the yearly wood consumption fee for each donation
ALTER TABLE donations ADD COLUMN yearly_wood_consumption DECIMAL(10, 2) NULL DEFAULT NULL;

-- Step 2: Drop yearly_wood_fee column from members table
-- This field has been moved to the donations table
ALTER TABLE members DROP COLUMN IF EXISTS yearly_wood_fee;

-- Step 3: Add yearly_wood_fee column to community_members table
-- This tracks the yearly wood fee for each community member/volunteer
ALTER TABLE community_members ADD COLUMN yearly_wood_fee DECIMAL(10, 2) DEFAULT 0;

-- =====================================================
-- Verification Queries (Run after migration to verify)
-- =====================================================
-- SHOW COLUMNS FROM donations;
-- SHOW COLUMNS FROM members;
-- SHOW COLUMNS FROM community_members;
-- SELECT * FROM donations LIMIT 5;
-- SELECT * FROM members LIMIT 5;
-- SELECT * FROM community_members LIMIT 5;
