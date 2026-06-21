# Cloudflare Free Tier Setup for DDoS Protection

## Overview
Cloudflare provides free DDoS protection, CDN, and security features that can significantly enhance your application's security posture.

## Setup Instructions

### 1. Create Cloudflare Account
1. Go to https://dash.cloudflare.com/sign-up
2. Sign up for a free account (no credit card required)
3. Verify your email address

### 2. Add Your Domain
1. Click "Add a Site"
2. Enter your domain (e.g., `palabapay.com`)
3. Select the Free plan
4. Cloudflare will scan your existing DNS records

### 3. Update DNS Records
1. Review the DNS records Cloudflare found
2. Ensure all records are correct
3. Change nameservers at your domain registrar to Cloudflare's nameservers:
   - `xxx.ns.cloudflare.com`
   - `yyy.ns.cloudflare.com`

### 4. Configure Security Settings

#### Firewall Rules
Go to Security > WAF > Custom Rules and add:

**Rule 1: Block Known Bad IPs**
```
Field: IP Address
Operator: is in
Value: (Cloudflare's threat intelligence list)
Action: Block
```

**Rule 2: Rate Limiting**
```
Field: URI Path
Operator: contains
Value: /customers/
Action: Rate Limit
Rate Limit: 100 requests per 10 minutes
```

#### Rate Limiting
Go to Security > WAF > Rate Limiting Rules:

**Customer Creation Rate Limit**
- URI: `/customers`
- Rate: 10 requests per 10 minutes
- Action: Challenge (CAPTCHA)

**API Rate Limit**
- URI: `/api/*`
- Rate: 100 requests per minute
- Action: Challenge

#### Bot Fight Mode
Enable Bot Fight Mode (Security > Bots) to challenge suspicious bots with JavaScript challenges.

### 5. SSL/TLS Configuration
Go to SSL/TLS > Overview:
- Set encryption mode to "Full (strict)"
- Enable Always Use HTTPS
- Enable Automatic HTTPS Rewrites

### 6. Caching Configuration
Go to Caching > Configuration:
- Caching Level: Standard
- Browser Cache TTL: 4 hours
- Enable Auto Minify for CSS, JS, HTML

### 7. Page Rules (Optional)
Create page rules for specific behavior:

**Rule 1: Cache Static Assets**
```
URL: *palabapay.com/assets/*
Settings: Cache Level: Cache Everything, Edge Cache TTL: 1 month
```

**Rule 2: Disable Caching for Admin**
```
URL: *palabapay.com/admin/*
Settings: Cache Level: Bypass
```

### 8. Analytics and Monitoring
- Enable Cloudflare Analytics (Security > Analytics)
- Set up email alerts for security events
- Monitor traffic patterns and attack attempts

## Environment Variables
Add to your `.env` file:
```env
# Cloudflare is external, no env vars needed
# But ensure your domain points to Cloudflare nameservers
```

## Testing
1. Verify DNS propagation: `nslookup yourdomain.com`
2. Test SSL: https://www.ssllabs.com/ssltest/
3. Test DDoS protection: Use a load testing tool (carefully!)
4. Check Cloudflare Analytics dashboard

## Benefits
- **DDoS Protection**: Automatic mitigation of DDoS attacks
- **CDN**: Global content delivery network
- **SSL/TLS**: Free SSL certificates
- **Web Application Firewall**: Basic WAF protection
- **Rate Limiting**: Edge-level rate limiting
- **Bot Protection**: Bot Fight Mode
- **Analytics**: Traffic and security analytics

## Cost
- **Free Tier**: $0/month
- Includes: Unlimited bandwidth, DDoS protection, CDN, SSL, WAF

## Maintenance
- Monitor Cloudflare dashboard regularly
- Review security events and adjust rules as needed
- Keep SSL/TLS settings updated
- Review analytics for unusual patterns

## Integration with Laravel
No code changes required - Cloudflare works at the DNS/edge level. Your Laravel application continues to work normally with enhanced security.
