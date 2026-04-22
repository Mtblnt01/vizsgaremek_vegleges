export interface Hairstyle {
  id: number;
  name: string;
  description: string | null;
  price: number;
  duration_min: number;
  created_at?: string;
  updated_at?: string;
}
