import { apiError } from "./errors";

interface Result<Data> {
  data?: Data;
  error?: unknown;
  response: Response;
}

export function unwrap<Data>(result: Result<Data>): Data {
  if (result.data === undefined) {
    throw apiError(result.response, result.error);
  }

  return result.data;
}
