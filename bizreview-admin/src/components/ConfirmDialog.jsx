import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { __ } from "@/lib/i18n";

/**
 * A confirmation dialog for an action that cannot be undone.
 *
 * @param {object}   props
 * @param {boolean}  props.open
 * @param {Function} props.onOpenChange
 * @param {Function} props.onConfirm
 * @param {string}   props.title
 * @param {string}   props.description
 * @param {string}   [props.confirmLabel]
 * @param {boolean}  [props.destructive] Style the confirm button as a
 *                                       destructive action. On by default,
 *                                       since that is what this is for.
 */
export default function ConfirmDialog({
  open,
  onOpenChange,
  onConfirm,
  title,
  description,
  confirmLabel,
  destructive = true,
}) {
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          {description && <DialogDescription>{description}</DialogDescription>}
        </DialogHeader>
        <DialogFooter className="gap-2">
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            {__("Cancel", "bizreview")}
          </Button>
          <Button
            variant={destructive ? "destructive" : "default"}
            onClick={onConfirm}
          >
            {confirmLabel || __("Delete", "bizreview")}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
