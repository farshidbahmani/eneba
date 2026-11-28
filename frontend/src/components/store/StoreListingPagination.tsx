interface StoreListingPaginationProps {
  total: number;
  limit: number;
  offset: number;
  onPageChange: (offset: number) => void;
}

export function StoreListingPagination({
  total,
  limit,
  offset,
  onPageChange,
}: StoreListingPaginationProps) {
  const page = Math.floor(offset / limit) + 1;
  const pageCount = Math.max(1, Math.ceil(total / limit));
  const hasPrev = offset > 0;
  const hasNext = offset + limit < total;

  return (
    <nav className="store-pagination" aria-label="Product pages">
      <button type="button" disabled={!hasPrev} onClick={() => onPageChange(Math.max(0, offset - limit))}>
        Previous
      </button>
      <span>
        Page {page} of {pageCount}
      </span>
      <button type="button" disabled={!hasNext} onClick={() => onPageChange(offset + limit)}>
        Next
      </button>
    </nav>
  );
}