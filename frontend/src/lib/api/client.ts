import createClient from "openapi-fetch";
import { MediaType } from "./media-types";
import type { paths } from "./schema";

export const api = createClient<paths>({
  baseUrl: globalThis.location?.origin ?? "",
  headers: { Accept: MediaType.JsonApi },
  fetch: (request) => globalThis.fetch(request),
});
