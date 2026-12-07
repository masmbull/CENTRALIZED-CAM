export interface User {
    id: string;
    name: string;
    email: string;
    role_id: string | null;
    is_active: boolean;
    permissions?: string[];
}
