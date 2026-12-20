export type Bounds = { attendance: number; pass: number; amber: number };
export type User = {
  id: number;
  name: string;
  role: "admin" | "officer" | "viewer";
  preferences: { bounds?: Bounds; language?: string };
  ack: string[];
};
export type Session = { user: User | null; demo: boolean; csrf: string };
export const initialFilters = {
  year: "",
  semester: "All semesters",
  city: "All cities",
  school: "All schools",
  level: "All levels",
  gender: "All genders",
  start: "",
  end: "",
};
export type Filters = typeof initialFilters;
export type School = { id: string; name: string; city: string; level: string };
type Metric =
  | "students"
  | "male"
  | "female"
  | "teachers"
  | "staff"
  | "gap"
  | "attendance"
  | "pass"
  | "rooms"
  | "sections"
  | "books"
  | "allocated"
  | "dispatched"
  | "received"
  | "distributed";
export type Row = {
  id: string;
  name: string;
  city?: string;
  level?: string;
  schools: number;
} & Record<Metric, number | null>;
export type Dashboard = {
  year: string;
  options: Record<string, string[]>;
  directory: School[];
  schools: Row[];
  cities: Row[];
  totals: Row;
  trend: { label: string; students: number | null; attendance: number | null }[];
  coverage: { reported: number; expected: number; asOf: string | null };
};
