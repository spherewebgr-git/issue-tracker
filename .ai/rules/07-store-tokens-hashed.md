---
title: Store tokens hashed
globs:
  - app/Support/**
  - app/Services/**
---
Generate private and single-use tokens with `App\Support\Token::make()`. Email the plain value, store only the hash, and never store the plain token.
