export interface LoginCredentials {
  email: string;
  password: string;
  remember?: boolean;
}

export interface ChamberUser {
  id: number;
  name: string;
  email: string;
  designation: string | null;
  phone: string | null;
  avatar_path: string | null;
  is_platform_admin: boolean;
  current_chamber_id: number | null;
  status: string;
  two_factor_enabled?: boolean;
}

export interface AuthMeResponse {
  user: ChamberUser;
  roles: string[];
  permissions: string[];
  /** Backend-computed: active membership, chamber id, or chamber Spatie role. */
  has_chamber_workspace?: boolean;
  current_chamber: Record<string, unknown> | null;
}
