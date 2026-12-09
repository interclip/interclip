import sweetAlert, { type SweetAlertOptions } from "sweetalert2";

export const alertUser = async (
  opts: SweetAlertOptions<any, any>,
  reload = false,
) => {
  await sweetAlert.fire(opts);
  if (reload) {
    location.reload();
  }
};

export function a11yClick(event: KeyboardEvent) {
  if (event.type === "keydown") {
    if (event.code === "Space" || event.code === "Enter") {
      return true;
    }
  } else {
    return false;
  }
}
