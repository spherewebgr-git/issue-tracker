---
title: Named limiters for guest routes, inline limits for auth
globs:
  - routes/**
  - app/Providers/**
---
Public guest routes use named limiters defined in `AppServiceProvider` with `RateLimiter::for()`, applied as `throttle:guest-submit` or `throttle:guest-resend`. Authentication routes use inline limits such as `throttle:10,1`.
