#!/bin/bash
#
# Seed Content Script for Stitch Glass Theme
# Creates sample posts with categories for the recent posts grid
#

# Check if WP-CLI is available
if ! command -v wp &> /dev/null; then
    echo "Error: WP-CLI is not installed or not in PATH"
    echo "Install it with: curl -sO https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar && chmod +x phar && mv phar /usr/local/bin/wp"
    exit 1
fi

echo "Seeding content for Stitch Glass theme..."

# Create categories
echo "Creating categories..."
wp term create category "Backend" --description="Backend architecture and development" || true
wp term create category "AI" --description="Artificial intelligence and machine learning" || true
wp term create category "Performance" --description="Performance optimization and scaling" || true
wp term create category "UI/UX" --description="User interface and experience design" || true

# Get category IDs
BACKEND_ID=$(wp term get category backend --by=slug --field=term_id 2>/dev/null || echo "1")
AI_ID=$(wp term get category ai --by=slug --field=term_id 2>/dev/null || echo "2")
PERF_ID=$(wp term get category performance --by=slug --field=term_id 2>/dev/null || echo "3")
UIUX_ID=$(wp term get category ui-ux --by=slug --field=term_id 2>/dev/null || echo "4")

echo "Categories created: Backend=$BACKEND_ID, AI=$AI_ID, Performance=$PERF_ID, UI/UX=$UIUX_ID"

# Create sample posts
echo "Creating sample posts..."

# Post 1: Featured Article
wp post create \
    --post_type=post \
    --post_title="The Architecture of a Modern WordPress Stack" \
    --post_content="How we scaled headless WordPress using GraphQL and Next.js to handle over 1M monthly visitors without breaking the bank or the server.

In this deep-dive article, we'll explore the architecture decisions that enabled our team to build a WordPress installation capable of handling massive traffic spikes while maintaining sub-second page loads across the globe.

## The Challenge

Traditional WordPress architectures struggle with:
- Database query bottlenecks under high load
- Static asset delivery at scale
- Complex frontend requirements

## Our Solution

By decoupling the frontend from WordPress using GraphQL and Next.js, we achieved:
- 99.9% uptime during traffic spikes
- Average TTFB under 200ms globally
- 40% reduction in hosting costs

Read on for the complete architecture breakdown..." \
    --post_status=publish \
    --post_date="2024-10-24 12:00:00" \
    --terms="category=$BACKEND_ID" \
    --post_meta="_thumbnail_id=https://lh3.googleusercontent.com/aida-public/AB6AXuDybbRq0JTCMd-9MMf55Kv0fMEY2cYORrI4WT6CgI0iKJYcJ3VnWpyXk0tYXkD6tN8J1iqMyZGNAzF3M15WK8nLcGzXCdiB43nKtW_XBGF55QG7Sjd_RnXTVc2hqMgZgm_OZ4cRhfld26cAztIXhBlRIK52A2u-kRNWo5p1-qyrilLoy_MM5IK3kfqTopNq1400slhY3KNM5TF53H2MwEIrY3SRtNmUrf3tqd93ITcPNCMAYOuYTaEflA4-giis-PoIpGRU0EatEI94"

# Post 2
wp post create \
    --post_type=post \
    --post_title="The Ghost in the Machine: Prompt Engineering for Devs" \
    --post_content="Going beyond the basics. How to structure complex prompts that actually output maintainable React components and SQL schemas.

After months of experimenting with large language models in production, I've developed a framework for prompt engineering that consistently produces better results than raw prompting.

## The Structure

A well-structured prompt includes:
- Clear context and constraints
- Explicit input/output specifications
- Quality criteria and edge cases

## Real Examples

We'll walk through actual production prompts used in our development workflow..." \
    --post_status=publish \
    --post_date="2024-10-24 12:00:00" \
    --terms="category=$AI_ID"

# Post 3
wp post create \
    --post_type=post \
    --post_title="Zero-Downtime PHP Deployments with Docker" \
    --post_content="A deep dive into orchestration. Blue-green strategies for WordPress environments using simple Docker Compose setups.

Deploying PHP applications without downtime has traditionally been complex. With Docker and a few clever tricks, we can achieve zero-downtime deployments that are surprisingly simple to implement.

## Blue-Green Deployment Strategy

The concept is straightforward: maintain two identical environments and switch traffic between them during deployments.

## Implementation

Here's our Docker Compose setup that makes this work..." \
    --post_status=publish \
    --post_date="2024-10-18 12:00:00" \
    --terms="category=$PERF_ID"

# Post 4
wp post create \
    --post_type=post \
    --post_title="The Luminous Lab: Crafting My Digital Identity" \
    --post_content="The design philosophy behind this very blog. Why I chose glassmorphism and the 'no-border' rule for a technical blog.

When designing this blog, I had a specific vision: create an aesthetic that feels technical and precise while maintaining warmth and approachability.

## The Problem with Traditional Tech Aesthetics

Most developer blogs fall into one of two traps:
1. Overly minimal to the point of being sterile
2. Over-designed with gradients and shadows that feel gimmicky

## My Solution: Luminous Depth

I developed a design language I call Luminous Depth, which combines:
- Glassmorphism with subtle gradients
- Generous whitespace
- Accent colors that pop against dark backgrounds..." \
    --post_status=publish \
    --post_date="2024-10-12 12:00:00" \
    --terms="category=$UIUX_ID"

echo "Content seeding complete!"
echo ""
echo "Next steps:"
echo "1. Navigate to Appearance > Menus in WordPress admin to set up your navigation"
echo "2. Visit the site editor at /wp-admin/site-editor.php to customize templates"
echo "3. Set your site title in Settings > General to update the header"
