import { useLocation } from 'react-router-dom';
import { EmptyState } from '../components/ui/EmptyState';

export function DeferredRoutePage() {
  const location = useLocation();

  return (
    <div className="storefront-content-width">
      <EmptyState message={`This part of the storefront is not available yet (${location.pathname}).`} />
    </div>
  );
}