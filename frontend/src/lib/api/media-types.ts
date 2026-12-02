export const MediaType = {
  JsonApi: "application/vnd.api+json",
  Json: "application/json",
  Problem: "application/problem+json",
} as const;

export type MediaType = (typeof MediaType)[keyof typeof MediaType];
