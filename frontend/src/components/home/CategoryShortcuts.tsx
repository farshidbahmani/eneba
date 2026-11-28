import { Link } from 'react-router-dom';
import type { CategoryShortcut } from '../../api/types';
import { EmptyState } from '../ui/EmptyState';
import './home.css';

interface CategoryShortcutsProps {
  title: string | null;
  items: CategoryShortcut[];
}

export function CategoryShortcuts({ title, items }: CategoryShortcutsProps) {
  return (
    <section className="home-section">
      {title ? <h2 className="home-section__title">{title}</h2> : null}
      {items.length === 0 ? (
        <EmptyState message="No category shortcuts configured." />
      ) : (
        <div className="category-shortcuts" role="list">
          {items.map((item) => (
            <Link
              key={`${item.genre}-${item.label}`}
              className="category-shortcuts__chip"
              to={`/products?genre=${encodeURIComponent(item.genre)}`}
              role="listitem"
            >
              {item.label}
            </Link>
          ))}
        </div>
      )}
    </section>
  );
}