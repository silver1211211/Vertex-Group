-- Rollback: 2026_07_11_000004_vip_1_16_structure
-- Restores VIP 0 to active, VIP 1 price to $16, removes seeded 15/16
-- rows (only if they were never activated/used), and resets return
-- percentages to the flat 4% the Investments-page migration seeded.
-- Does NOT touch duration_hours/display_order/display_name columns
-- themselves (dropping columns is riskier than leaving them inert).

DELETE FROM svip_tiers WHERE svip_level IN (15, 16) AND status = 'inactive';

UPDATE svip_tiers SET status = 'active' WHERE svip_level = 0;

UPDATE svip_tiers SET unlock_amount = 16.00 WHERE svip_level = 1 AND unlock_amount = 10.00;

UPDATE svip_tiers SET investment_return_percentage = 0.0400 WHERE svip_level BETWEEN 1 AND 14;
