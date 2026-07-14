-- VIP 0 is not a plan. Keep users.svip_level = 0 as the internal
-- "no plan purchased" sentinel, but remove the tier itself permanently.
DELETE FROM svip_tiers WHERE svip_level = 0;
