# Chemnox Mobile App

Expo + React Native + TypeScript field-force app for the Chemnox Laravel API.

## Run

```bash
npm ci
npm run android
```

Use the login screen API Base URL field to point at the backend, for example:

- `https://chemnox.in`
- `http://192.168.1.10:8000` for local device testing

The app consumes `/api/v1` endpoints from the Laravel `Webkul/MobileApi` package.

To set the default server for a build, copy `.env.example` to `.env`. See [the deployment guide](../../docs/mobile-deployment.md) for APK builds.
