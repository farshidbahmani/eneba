import { cleanup, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vitest';

import { DismissibleScopeProvider } from './DismissibleScope';
import { useDismissible } from './useDismissible';

function DemoMenu({ id, label }: { id: string; label: string }) {
  const [open, setOpen] = useState(false);
  const { rootRef, toggleSurface } = useDismissible<HTMLDivElement>({
    open,
    onOpenChange: setOpen,
    scopeId: id,
  });

  return (
    <div ref={rootRef}>
      <button type="button" onClick={() => toggleSurface()}>
        {label}
      </button>
      {open ? <p>{label} open</p> : null}
    </div>
  );
}

import { useState } from 'react';

function DemoPair() {
  return (
    <DismissibleScopeProvider>
      <DemoMenu id="menu-a" label="Menu A" />
      <DemoMenu id="menu-b" label="Menu B" />
    </DismissibleScopeProvider>
  );
}

describe('useDismissible', () => {
  afterEach(() => {
    cleanup();
  });

  it('closes on outside click and Escape', async () => {
    const user = userEvent.setup();
    render(<DemoMenu id="solo" label="Menu A" />);

    await user.click(screen.getByRole('button', { name: 'Menu A' }));
    expect(screen.getByText('Menu A open')).toBeInTheDocument();

    await user.click(document.body);
    expect(screen.queryByText('Menu A open')).not.toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: 'Menu A' }));
    await user.keyboard('{Escape}');
    expect(screen.queryByText('Menu A open')).not.toBeInTheDocument();
  });

  it('closes the previous menu when another opens in the same scope', async () => {
    const user = userEvent.setup();
    render(<DemoPair />);

    await user.click(screen.getByRole('button', { name: 'Menu A' }));
    expect(screen.getByText('Menu A open')).toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: 'Menu B' }));
    expect(screen.queryByText('Menu A open')).not.toBeInTheDocument();
    expect(screen.getByText('Menu B open')).toBeInTheDocument();
  });
});