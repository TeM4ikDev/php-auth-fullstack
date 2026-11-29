import { cn } from '@/utils/cn';
import { Description, Dialog, DialogPanel, DialogTitle } from '@headlessui/react';
import { motion, useDragControls, useMotionValue, useReducedMotion, type PanInfo, type Variants } from 'framer-motion';
import { X } from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';

interface Props {
  title?: string | ReactNode;
  description?: string | ReactNode;
  onClose?: () => void;
  children?: React.ReactNode;
  isOpen: boolean;
  setIsOpen: (arg: boolean) => void;
  className?: string;
  onOpened?: () => void;
  onDone?: () => void;
  stableHeight?: boolean;
}

const EASE_OPEN: [number, number, number, number] = [0.22, 1, 0.36, 1];
const EASE_CLOSE: [number, number, number, number] = [0.4, 0, 0.2, 1];

const DURATION_MOBILE = 0.3;
const DURATION_DESKTOP = 0.3;
const DURATION_REDUCED = 0.5;

const MOBILE_QUERY = '(max-width: 767px)';
const SWIPE_CLOSE_OFFSET = 100;
const SWIPE_CLOSE_VELOCITY = 600;
const PULL_UP_ELASTIC = 0.12;

const getIsMobile = () => typeof window !== 'undefined' && window.matchMedia(MOBILE_QUERY).matches;

export function Modal({ title, className, description, children, onClose, isOpen, setIsOpen, onOpened, onDone, stableHeight = true }: Props) {
  const [isMobile, setIsMobile] = useState(getIsMobile);
  const dragControls = useDragControls();
  const reducedMotion = useReducedMotion();
  const hasFiredOpenedRef = useRef(false);
  const panelRef = useRef<HTMLDivElement>(null);
  const y = useMotionValue(0);
  const [isMounted, setIsMounted] = useState(isOpen);

  const [lockedHeight, setLockedHeight] = useState(0);

  if (isOpen && !isMounted) setIsMounted(true);
  if ((!isOpen || !stableHeight) && lockedHeight !== 0) setLockedHeight(0);

  useEffect(() => {
    if (!isOpen || !stableHeight) return;
    const panel = panelRef.current;
    if (!panel) return;

    const observer = new ResizeObserver(() => {
      const height = panel.getBoundingClientRect().height;
      setLockedHeight((current) => (height > current ? height : current));
    });
    observer.observe(panel);
    return () => observer.disconnect();
  }, [isOpen, isMounted, stableHeight]);

  useEffect(() => {
    const mql = window.matchMedia(MOBILE_QUERY);
    const onChange = (e: MediaQueryListEvent) => setIsMobile(e.matches);
    mql.addEventListener('change', onChange);
    return () => mql.removeEventListener('change', onChange);
  }, []);

  const close = () => {
    if (!isOpen) return;
    setIsOpen(false);
    onClose?.();
  };

  const onDragEnd = (_: MouseEvent | TouchEvent | PointerEvent, info: PanInfo) => {
    if (info.offset.y > SWIPE_CLOSE_OFFSET || info.velocity.y > SWIPE_CLOSE_VELOCITY) close();
  };

  const duration = reducedMotion ? DURATION_REDUCED : isMobile ? DURATION_MOBILE : DURATION_DESKTOP;
  const openTransition = { duration, ease: EASE_OPEN };
  const closeTransition = { duration, ease: EASE_CLOSE };

  const panelVariants: Variants = reducedMotion
    ? { closed: { opacity: 0, transition: closeTransition }, open: { opacity: 1, transition: openTransition } }
    : isMobile
      ? {
          closed: () => {
            const rect = panelRef.current?.getBoundingClientRect();
            return {
              y: rect ? y.get() + window.innerHeight - rect.top : window.innerHeight,
              transition: closeTransition,
            };
          },
          open: { y: 0, transition: openTransition },
        }
      : {
          closed: { opacity: 0, scale: 0.96, y: 8, transition: closeTransition },
          open: { opacity: 1, scale: 1, y: 0, transition: openTransition },
        };

  const onPanelAnimationComplete = (definition: unknown) => {
    if (definition === 'open') {
      if (hasFiredOpenedRef.current) return;
      hasFiredOpenedRef.current = true;
      onOpened?.();
    } else if (definition === 'closed' && !isOpen) {
      hasFiredOpenedRef.current = false;
      setIsMounted(false);
      onDone?.();
    }
  };

  if (!isMounted) return null;

  return (
    <Dialog static open onClose={close} className="relative z-50 font-bold">
      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: isOpen ? 1 : 0 }}
        transition={{ duration, ease: 'linear' }}
        className="fixed inset-0 bg-surface-scrim"
        style={{ willChange: 'opacity' }}
        aria-hidden="true"
      />

      <div className="pointer-events-none fixed inset-0 flex items-end justify-center p-2 md:items-center md:px-4">
        <DialogPanel className={cn('w-full max-w-md', isOpen ? 'pointer-events-auto' : 'pointer-events-none')}>
          <motion.div
            ref={panelRef}
            variants={panelVariants}
            initial="closed"
            animate={isOpen ? 'open' : 'closed'}
            drag={isMobile ? 'y' : false}
            dragControls={dragControls}
            dragListener={false}
            dragConstraints={{ top: 0, bottom: 0 }}
            dragElastic={{ top: PULL_UP_ELASTIC, bottom: 0.6 }}
            dragMomentum={false}
            onDragEnd={onDragEnd}
            onAnimationComplete={onPanelAnimationComplete}
            style={{ y, willChange: 'transform, opacity', minHeight: lockedHeight ? `min(${lockedHeight}px, 90vh)` : undefined }}
            className={cn(
              'flex max-h-[90vh] min-h-[15vh] w-full flex-col overflow-hidden rounded-2xl border border-surface-border-strong bg-surface-raised p-4 pt-1 shadow-2xl',
              className,
            )}
          >
            <div
              onPointerDown={(e) => isMobile && dragControls.start(e)}
              className="relative flex h-12 shrink-0 touch-none items-center justify-between"
            >
              <div className="h-7 w-7" aria-hidden="true" />
              <span aria-hidden className="h-1 w-9 rounded-full bg-surface-overlay md:invisible" />
              <button
                type="button"
                onClick={close}
                onPointerDown={(e) => e.stopPropagation()}
                className="flex h-7 w-7 items-center justify-center rounded-full bg-surface-overlay text-text-primary/60 transition-colors glass-border hover:text-text-primary"
                aria-label="Close"
              >
                <X className="h-[1.125rem] w-[1.125rem]" />
              </button>
            </div>

            <div className="flex min-h-0 flex-1 flex-col gap-4">
              {(title || description) && (
                <div className="flex shrink-0 flex-col gap-0.5">
                  {title && (
                    <DialogTitle as="h3" className="text-xl text-text-primary">
                      {title}
                    </DialogTitle>
                  )}

                  {description && (
                    <Description as="p" className="text-sm font-normal leading-[1.125rem] text-text-secondary">
                      {description}
                    </Description>
                  )}
                </div>
              )}

              <div
                className="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto overscroll-contain"
                style={{ paddingBottom: 'var(--safe-area-inset-bottom)' }}
              >
                {children}
              </div>
            </div>
          </motion.div>
        </DialogPanel>
      </div>
    </Dialog>
  );
}
