export interface Violation {
  propertyPath: string;
  message: string;
}

export class ApiError extends Error {
  readonly status: number;
  readonly violations: Violation[];

  constructor(status: number, message: string, violations: Violation[] = []) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.violations = violations;
  }
}

interface ErrorBody {
  title?: string | null;
  detail?: string | null;
  violations?: Violation[];
  errors?: { title?: string | null; detail?: string | null }[];
}

export function apiError(response: Response, body: unknown): ApiError {
  const error = (
    typeof body === "object" && body !== null ? body : {}
  ) as ErrorBody;
  const first = error.errors?.[0];
  const message =
    error.detail ||
    first?.detail ||
    error.title ||
    first?.title ||
    response.statusText ||
    `HTTP ${response.status}`;

  return new ApiError(response.status, message, error.violations ?? []);
}
