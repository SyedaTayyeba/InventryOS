import { X } from 'lucide-react';
import { useEffect } from 'react';

export default function Modal({
  title,
  onClose,
  children,
}: {
  title: string;
  onClose: () => void;
  children: React.ReactNode;
}) {
  // Escape closes the modal — this is a data-entry tool used all day, keyboard
  // shortcuts matter more here than on a marketing site.
  useEffect(() => {
    const handler = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
    window.addEventListener('keydown', handler);
    return () => window.removeEventListener('keydown', handler);
  }, [onClose]);

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-floor-900/60 p-4" onClick={onClose}>
      <div
        role="dialog"
        aria-modal="true"
        aria-label={title}
        onClick={(e) => e.stopPropagation()}
        className="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-md border border-floor-200 shadow-xl"
      >
        <div className="flex items-center justify-between px-5 py-3 border-b border-floor-200">
          <h2 className="font-semibold text-floor-900">{title}</h2>
          <button
            onClick={onClose}
            aria-label="Close"
            className="p-1 rounded-sm text-floor-400 hover:text-floor-700 hover:bg-floor-100"
          >
            <X size={18} />
          </button>
        </div>
        <div className="p-5">{children}</div>
      </div>
    </div>
  );
}
