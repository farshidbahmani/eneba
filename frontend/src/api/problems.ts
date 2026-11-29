export class ApiError extends Error {
  status: number;
  type?: string;
  extensions: Record<string, unknown>;

  constructor(message: string, status: number, type?: string, extensions: Record<string, unknown> = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.type = type;
    this.extensions = extensions;
  }
}

export async function readApiError(response: Response): Promise<ApiError> {
  const contentType = response.headers.get('content-type') ?? '';
  if (contentType.includes('problem+json')) {
    const body = (await response.json()) as {
      title?: string;
      detail?: string;
      type?: string;
      pendingOrderId?: string;
      [key: string]: unknown;
    };
    const message = body.detail?.trim() || body.title?.trim() || `Request failed (${response.status})`;
    const { title: _t, detail: _d, type, status: _s, ...rest } = body;
    return new ApiError(message, response.status, typeof type === 'string' ? type : undefined, rest);
  }

  return new ApiError(`Request failed (${response.status})`, response.status);
}

export function getUserFacingError(error: unknown): string {
  if (error instanceof ApiError) {
    return error.message;
  }
  return 'Something went wrong. Please try again.';
}

export async function parseJsonOrThrow<T>(response: Response): Promise<T> {
  if (!response.ok) {
    throw await readApiError(response);
  }
  if (response.status === 204) {
    return undefined as T;
  }
  return response.json() as Promise<T>;
}