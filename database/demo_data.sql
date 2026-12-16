-- GST Calculator Pro - OPTIONAL demo data.
-- Installed only when "Install demo data" is ticked in the installer.
-- All records are clearly labelled DEMO and contain no real business data.
-- Placeholders {{COMPANY_ID}} and {{USER_ID}} are replaced by the installer.
-- For a manual phpMyAdmin import, replace them with real ids first.

INSERT INTO calculation_history (company_id, user_id, calc_type, title, input_json, result_json, taxable_value, tax_amount, total_amount) VALUES
({{COMPANY_ID}}, {{USER_ID}}, 'gst_line', 'DEMO: 18% exclusive, intra-state',
 '{"amount":"1000","rate":"18","quantity":"1","price_mode":"exclusive","supply_type":"intra"}',
 '{"taxable_value":"1000.00","cgst":"90.00","sgst":"90.00","igst":"0.00","cess":"0.00","total_tax":"180.00","total":"1180.00","gst_rate":"18","cgst_rate":"9","sgst_rate":"9","igst_rate":"0","state_tax_label":"SGST","price_mode":"exclusive","supply_type":"intra"}',
 1000.00, 180.00, 1180.00),
({{COMPANY_ID}}, {{USER_ID}}, 'gst_line', 'DEMO: 5% inclusive, inter-state',
 '{"amount":"1050","rate":"5","quantity":"1","price_mode":"inclusive","supply_type":"inter"}',
 '{"taxable_value":"1000.00","cgst":"0.00","sgst":"0.00","igst":"50.00","cess":"0.00","total_tax":"50.00","total":"1050.00","gst_rate":"5","cgst_rate":"0","sgst_rate":"0","igst_rate":"5","state_tax_label":null,"price_mode":"inclusive","supply_type":"inter"}',
 1000.00, 50.00, 1050.00);
