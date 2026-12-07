import { useCallback, useEffect, useState } from "react";
import api from "../api/axios.js";

export function requestError(error) {
  const response = error.response;
  if (response?.status === 401 || response?.status === 419) {
    window.location.reload();
    return "Your session has expired.";
  }
  if (response?.status === 403)
    return "You no longer have access to this journal.";
  if (response?.status === 404) return "This record is no longer available.";
  if (response?.status === 422)
    return (
      Object.values(response.data.errors || {})
        .flat()
        .join(" ") || response.data.message
    );
  if (response?.status === 429)
    return "Too many attempts. Please try again in a minute.";
  if (response?.status === 409) return response.data.message;
  return "We couldn’t complete your request. Please try again.";
}

export function useResource(url) {
  const [revision, setRevision] = useState(0);
  const [result, setResult] = useState(null);
  const refresh = useCallback(() => setRevision((value) => value + 1), []);
  useEffect(() => {
    const controller = new AbortController();
    api
      .get(url, { signal: controller.signal })
      .then(({ data }) => {
        if (!controller.signal.aborted) setResult({ url, data });
      })
      .catch((error) => {
        if (!controller.signal.aborted)
          setResult({ url, error: requestError(error) });
      });
    return () => controller.abort();
  }, [url, revision]);
  useEffect(() => {
    const onVisible = () => {
      if (!document.hidden) refresh();
    };
    document.addEventListener("visibilitychange", onVisible);
    const timer = setInterval(onVisible, 60000);
    return () => {
      document.removeEventListener("visibilitychange", onVisible);
      clearInterval(timer);
    };
  }, [refresh]);
  return { ...(result?.url === url ? result : {}), refresh };
}
