export const DEMO_OWNER = {
  email: "ravi@advocatesuite.test",
  password: "Password@123",
};

export const DEMO_CLIENT = {
  email: "client@advocatesuite.test",
  password: "Password@123",
};

export const API_BASE = process.env.PLAYWRIGHT_API_URL ?? "http://localhost:8000";
export const WEB_BASE = process.env.PLAYWRIGHT_BASE_URL ?? "http://localhost:3000";