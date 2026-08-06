#!/usr/bin/env bash

echo "==================== OPPORTUNITY INTELLIGENCE ===================="

echo
echo "----- Blade -----"
cat resources/views/components/cockpit/opportunity-intelligence.blade.php

echo
echo "----- OpportunityPlan -----"
cat TTIP/ttip_tos/tos/models/opportunity_plan.py

echo
echo "----- Opportunity Intelligence (Analytics) -----"
cat TTIP/ttip_analytics/analytics/models/opportunity_intelligence.py

echo
echo "----- Opportunity Report -----"
cat TTIP/ttip_analytics/analytics/models/opportunity_report.py

echo
echo "----- Opportunity -----"
cat TTIP/ttip_analytics/analytics/models/opportunity.py
