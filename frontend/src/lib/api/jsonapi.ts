interface Document<Attributes> {
  data?: { id: string; attributes?: Attributes };
}

export type Resource<Attributes> = { id: string } & Required<Attributes>;

export function resource<Attributes extends object>(
  document: Document<Attributes> | undefined,
): Resource<Attributes> {
  if (!document?.data?.attributes) {
    throw new Error("The response is not a JSON:API resource document.");
  }

  return {
    id: document.data.id,
    ...(document.data.attributes as Required<Attributes>),
  };
}
