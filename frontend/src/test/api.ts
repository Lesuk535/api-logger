import { MediaType } from "@/lib/api";
import { http, HttpResponse } from "msw";

export const user = {
  id: "1",
  email: "admin@example.com",
  createdAt: "2026-12-01T15:14:57+00:00",
};

function notAcceptable(expected: MediaType) {
  return HttpResponse.json(
    { status: 406, detail: `Expected Accept: ${expected}.` },
    { status: 406, headers: { "Content-Type": MediaType.Problem } },
  );
}

export function meReturnsUser() {
  return http.get("*/api/auth/me", ({ request }) => {
    if (request.headers.get("Accept") !== MediaType.JsonApi) {
      return notAcceptable(MediaType.JsonApi);
    }
    if (request.headers.get("Authorization") !== "Bearer jwt") {
      return HttpResponse.json(
        {
          errors: [
            {
              status: "401",
              title: "Unauthorized",
              detail: "Invalid JWT Token.",
            },
          ],
        },
        { status: 401, headers: { "Content-Type": MediaType.JsonApi } },
      );
    }

    return HttpResponse.json(
      {
        data: {
          id: user.id,
          type: "User",
          attributes: { email: user.email, createdAt: user.createdAt },
        },
      },
      { headers: { "Content-Type": MediaType.JsonApi } },
    );
  });
}

export function meFails(status: number) {
  return http.get("*/api/auth/me", () =>
    HttpResponse.json(
      { errors: [{ status: String(status), title: "Internal Server Error" }] },
      { status, headers: { "Content-Type": MediaType.JsonApi } },
    ),
  );
}

export function loginReturns(
  status: number,
  body: object,
  headers: Record<string, string> = {},
) {
  return http.post("*/api/auth/login", ({ request }) => {
    if (request.headers.get("Accept") !== MediaType.Json) {
      return notAcceptable(MediaType.Json);
    }

    return HttpResponse.json(body, {
      status,
      headers: {
        "Content-Type": status === 200 ? MediaType.Json : MediaType.Problem,
        ...headers,
      },
    });
  });
}
