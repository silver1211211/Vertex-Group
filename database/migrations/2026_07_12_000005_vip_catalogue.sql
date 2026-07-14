-- Replace all active VIP plan prices and returns with the approved 14-plan catalogue.
UPDATE svip_tiers SET unlock_amount=17,investment_return_percentage=.04,max_daily_profit=.68,task_profit_per_completion=.68,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=1;
UPDATE svip_tiers SET unlock_amount=45,investment_return_percentage=.05,max_daily_profit=2.25,task_profit_per_completion=2.25,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=2;
UPDATE svip_tiers SET unlock_amount=95,investment_return_percentage=.06,max_daily_profit=5.70,task_profit_per_completion=5.70,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=3;
UPDATE svip_tiers SET unlock_amount=185,investment_return_percentage=.07,max_daily_profit=12.95,task_profit_per_completion=12.95,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=4;
UPDATE svip_tiers SET unlock_amount=350,investment_return_percentage=.08,max_daily_profit=28,task_profit_per_completion=28,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=5;
UPDATE svip_tiers SET unlock_amount=650,investment_return_percentage=.09,max_daily_profit=58.50,task_profit_per_completion=58.50,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=6;
UPDATE svip_tiers SET unlock_amount=1150,investment_return_percentage=.10,max_daily_profit=115,task_profit_per_completion=115,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=7;
UPDATE svip_tiers SET unlock_amount=2100,investment_return_percentage=.11,max_daily_profit=231,task_profit_per_completion=231,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=8;
UPDATE svip_tiers SET unlock_amount=4200,investment_return_percentage=.13,max_daily_profit=546,task_profit_per_completion=546,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=9;
UPDATE svip_tiers SET unlock_amount=8000,investment_return_percentage=.15,max_daily_profit=1200,task_profit_per_completion=1200,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=10;
UPDATE svip_tiers SET unlock_amount=15000,investment_return_percentage=.18,max_daily_profit=2700,task_profit_per_completion=2700,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=11;
UPDATE svip_tiers SET unlock_amount=30000,investment_return_percentage=.20,max_daily_profit=6000,task_profit_per_completion=6000,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=12;
UPDATE svip_tiers SET unlock_amount=60000,investment_return_percentage=.23,max_daily_profit=13800,task_profit_per_completion=13800,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=13;
UPDATE svip_tiers SET unlock_amount=150000,investment_return_percentage=.26,max_daily_profit=39000,task_profit_per_completion=39000,daily_tasks_limit=1,duration_hours=18,status='active' WHERE svip_level=14;
UPDATE svip_tiers SET status='inactive' WHERE svip_level NOT BETWEEN 1 AND 14;
